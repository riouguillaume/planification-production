<?php

namespace App\Services\Planning;

use App\Models\ManufacturingOrder;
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
 * Sous-lot C.2 : fin de liste (création, renumérotation au sens de G6,
 * QC15, QC16, LC10) et tri naturel des numéros (C-20). Le déplacement et le
 * rétablissement du tri arrivent au sous-lot C.3.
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
