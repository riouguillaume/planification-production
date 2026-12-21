<?php

namespace App\Services\Planning;

use App\Exceptions\ManufacturingOrderMissing;
use App\Exceptions\ManufacturingOrderOrderChanged;
use App\Models\ManufacturingOrder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Ordre manuel commun des lignes d'OF (E2 quinquies ; conception du lot C,
 * § 2.3) : entiers espacés de ManufacturingOrder::POSITION_STEP.
 *
 * Toute écriture de l'ordre verrouille d'abord toutes les lignes
 * (SELECT ... FOR UPDATE) : les écritures d'ordre sont sérialisées et deux
 * calculs simultanés ne peuvent pas produire la même position. À appeler
 * dans une transaction.
 *
 * - fin de liste : création, renumérotation au sens de G6 (QC15, QC16,
 *   LC10) ;
 * - déplacement d'un OF par rapport à une ancre, dans l'ordre enregistré
 *   au moment de l'action (QC23, C-25) ;
 * - rétablissement du tri naturel des numéros (C-20, C-24, C-58).
 *
 * L'ordre ne modifie pas la version des OF (C-26) et n'est pas journalisé
 * (QC31).
 */
class ManufacturingOrderPositions
{
    /**
     * Position de fin de liste : la plus grande position, plus un écart.
     * Verrouille toutes les lignes jusqu'à la fin de la transaction.
     */
    public function endOfList(): int
    {
        $positions = ManufacturingOrder::query()
            ->inDisplayOrder()
            ->lockForUpdate()
            ->pluck('position');

        return (int) $positions->max() + ManufacturingOrder::POSITION_STEP;
    }

    /**
     * Place l'OF $orderId juste avant ou juste après l'OF $anchorId, dans
     * l'ordre enregistré au moment de l'action (QC23, C-25) : seul l'OF
     * déplacé change de position, sauf si l'écart entre l'ancre et son
     * voisin est épuisé ; tout l'ordre est alors renuméroté (k × écart).
     * Entre l'ancre et une extrémité de la liste, la nouvelle position est
     * celle de l'ancre plus ou moins un écart.
     *
     * L'OF déplacé déjà à la place demandée : rien n'est écrit.
     *
     * @param  'before'|'after'  $placement
     * @return list<array{id: int, position: int}> ordre complet à jour
     *
     * @throws ManufacturingOrderMissing OF déplacé supprimé entre-temps (C-27)
     * @throws ManufacturingOrderOrderChanged ancre supprimée entre-temps
     */
    public function move(int $orderId, int $anchorId, string $placement): array
    {
        $rows = $this->lockedOrder();

        $currentIndex = $rows->search(fn (array $row): bool => $row['id'] === $orderId);
        if ($currentIndex === false) {
            throw new ManufacturingOrderMissing;
        }

        $others = $rows->reject(fn (array $row): bool => $row['id'] === $orderId)->values();
        $anchorIndex = $others->search(fn (array $row): bool => $row['id'] === $anchorId);
        if ($anchorIndex === false) {
            throw new ManufacturingOrderOrderChanged;
        }

        $targetIndex = $placement === 'before' ? $anchorIndex : $anchorIndex + 1;
        if ($targetIndex === $currentIndex) {
            return $rows->all();
        }

        $previous = $others->get($targetIndex - 1)['position'] ?? null;
        $next = $others->get($targetIndex)['position'] ?? null;

        $position = match (true) {
            $previous === null => $next - ManufacturingOrder::POSITION_STEP,
            $next === null => $previous + ManufacturingOrder::POSITION_STEP,
            $next - $previous >= 2 => intdiv($previous + $next, 2),
            default => null,
        };

        $moved = ['id' => $orderId, 'position' => $position];
        $others->splice($targetIndex, 0, [$moved]);

        if ($position === null) {
            return $this->renumber($others, $rows);
        }

        $this->savePosition($orderId, $position);

        return $others->all();
    }

    /**
     * Rétablit le tri naturel des numéros pour tous les OF, terminés compris
     * (C-20, C-24, C-58, QC22), départagé par identifiant, puis renumérote
     * (k × écart).
     *
     * @return list<array{id: int, position: int}> ordre complet à jour
     */
    public function resetToNaturalOrder(): array
    {
        $orders = ManufacturingOrder::query()
            ->inDisplayOrder()
            ->lockForUpdate()
            ->get(['id', 'number', 'position']);

        $current = $orders->map(fn (ManufacturingOrder $order): array => [
            'id' => $order->id,
            'position' => $order->position,
        ]);

        $sorted = $orders
            ->sort(fn (ManufacturingOrder $a, ManufacturingOrder $b): int => self::compareNumbers($a->number, $b->number) ?: $a->id <=> $b->id)
            ->map(fn (ManufacturingOrder $order): array => ['id' => $order->id, 'position' => $order->position])
            ->values();

        return $this->renumber($sorted, $current);
    }

    /**
     * Toutes les lignes (identifiant, position) dans l'ordre d'affichage,
     * verrouillées jusqu'à la fin de la transaction.
     *
     * @return Collection<int, array{id: int, position: int}>
     */
    private function lockedOrder(): Collection
    {
        return ManufacturingOrder::query()
            ->inDisplayOrder()
            ->lockForUpdate()
            ->get(['id', 'position'])
            ->map(fn (ManufacturingOrder $order): array => ['id' => $order->id, 'position' => $order->position])
            ->values();
    }

    /**
     * Attribue les positions k × écart (k à partir de 1) dans l'ordre donné ;
     * seules les lignes dont la position change sont écrites.
     *
     * @param  Collection<int, array{id: int, position: int|null}>  $ordered
     * @param  Collection<int, array{id: int, position: int}>  $current
     * @return list<array{id: int, position: int}>
     */
    private function renumber(Collection $ordered, Collection $current): array
    {
        $before = $current->pluck('position', 'id');

        return $ordered->values()->map(function (array $row, int $index) use ($before): array {
            $position = ($index + 1) * ManufacturingOrder::POSITION_STEP;

            if ($before->get($row['id']) !== $position) {
                $this->savePosition($row['id'], $position);
            }

            return ['id' => $row['id'], 'position' => $position];
        })->all();
    }

    /**
     * Écrit la position seule : ni la version (C-26) ni le journal (QC31).
     */
    private function savePosition(int $orderId, int $position): void
    {
        ManufacturingOrder::query()->whereKey($orderId)->update(['position' => $position]);
    }

    /**
     * Comparaison de deux numéros en tri naturel, insensible à la casse et
     * aux accents (C-20, C-58) : « OF-2 », « of-3 », « OF-10 », « OF-0125 ».
     *
     * La clé normalisée est découpée en suites de chiffres et de
     * non-chiffres. Les suites de chiffres se comparent par valeur
     * numérique, sans conversion en entier (pas de débordement) : longueur
     * sans zéros de tête, puis chaînes. strnatcmp() n'est pas utilisée : elle
     * traite une suite commençant par 0 comme une partie décimale et range
     * « OF-0125 » avant « OF-2 ». À valeur égale, le numéro qui a le moins de
     * zéros de tête vient d'abord (« OF-125 » avant « OF-0125 »). Égalité
     * complète : 0 ; l'appelant départage par identifiant (ordre de
     * création).
     *
     * Pas d'extension intl (Collator) : sa présence sur OVH n'est pas
     * vérifiée.
     */
    public static function compareNumbers(string $first, string $second): int
    {
        $firstParts = self::parts($first);
        $secondParts = self::parts($second);
        $zerosTieBreak = 0;

        foreach ($firstParts as $i => $part) {
            if (! array_key_exists($i, $secondParts)) {
                return 1;
            }

            $other = $secondParts[$i];

            if (ctype_digit($part) && ctype_digit($other)) {
                $value = ltrim($part, '0');
                $otherValue = ltrim($other, '0');
                $result = (strlen($value) <=> strlen($otherValue)) ?: strcmp($value, $otherValue) <=> 0;

                if ($result !== 0) {
                    return $result;
                }

                if ($zerosTieBreak === 0) {
                    $zerosTieBreak = strlen($part) <=> strlen($other);
                }

                continue;
            }

            $result = strcmp($part, $other) <=> 0;
            if ($result !== 0) {
                return $result;
            }
        }

        if (count($firstParts) < count($secondParts)) {
            return -1;
        }

        return $zerosTieBreak;
    }

    /**
     * Clé normalisée (minuscules, sans accents) découpée en suites de
     * chiffres et de non-chiffres.
     *
     * @return list<string>
     */
    private static function parts(string $number): array
    {
        $key = Str::lower(Str::ascii($number));

        return preg_split('/(\d+)/', $key, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY) ?: [];
    }
}
