<?php

namespace Database\Seeders;

use App\Enums\OperationColor;
use App\Models\ManufacturingOrder;
use App\Models\OperationType;
use App\Services\Planning\ManufacturingOrderPositions;
use App\Support\HalfDay;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Données de démonstration de la frise (spécification 002, LC2, QC12, LC12,
 * C-41 ; conception du lot C, § 5).
 *
 * Refusées par le code hors des environnements local et testing (liste
 * blanche : un environnement mal nommé est refusé aussi). Non appelées par
 * DatabaseSeeder : lancement explicite
 * « php artisan db:seed --class=PlanningDemoSeeder ».
 *
 * Les opérations sont placées autour de la semaine courante (lundi
 * matin noté W) ; en fin de mois, une partie n'est visible qu'au mois suivant.
 * Aucune donnée existante n'est modifiée ni supprimée : les types
 * d'opérations existants sont réutilisés, et le chargement est refusé si
 * l'un des numéros de démonstration existe déjà.
 */
class PlanningDemoSeeder extends Seeder
{
    /**
     * Types créés seulement s'il n'existe aucun type actif.
     *
     * @var array<string, OperationColor>
     */
    private const DEFAULT_TYPES = [
        'Usinage' => OperationColor::Blue,
        'Soudage' => OperationColor::Green,
        'Contrôle' => OperationColor::Yellow,
        'Peinture' => OperationColor::Purple,
    ];

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Données de démonstration interdites hors local et test.');
        }

        $orders = $this->orders(HalfDay::currentWeekStart());

        $existing = ManufacturingOrder::query()->whereIn('number', array_column($orders, 'number'))->pluck('number');
        if ($existing->isNotEmpty()) {
            throw new RuntimeException('Données de démonstration déjà chargées (OF existants : '.$existing->implode(', ').').');
        }

        DB::transaction(function () use ($orders): void {
            $types = $this->operationTypes();
            $position = (int) ManufacturingOrder::query()->max('position');

            foreach ($this->naturallySorted($orders) as $data) {
                $position += ManufacturingOrder::POSITION_STEP;

                $order = new ManufacturingOrder(['number' => $data['number'], 'description' => $data['description']]);
                $order->position = $position;
                $order->completed_at = $data['completed'] ? now() : null;
                $order->save();

                foreach ($data['operations'] as $i => [$start, $end]) {
                    $order->operations()->create([
                        'operation_type_id' => $types[$i % count($types)],
                        'start_half_day' => $start,
                        'end_half_day' => $end,
                    ]);
                }
            }
        });
    }

    /**
     * OF de démonstration (QC12). Opérations en [début, fin[ de
     * demi-journées, relatives au lundi matin W de la semaine courante ;
     * les débordements visent les quatre semaines [W, W + 56[.
     *
     * @return list<array{number: string, description: string|null, completed: bool, operations: list<array{int, int}>}>
     */
    private function orders(int $w): array
    {
        return [
            // Ordre volontairement non trié : les positions suivent le tri
            // naturel des numéros (C-20).
            ['number' => 'OF-10', 'description' => 'Arbre de transmission : usinage, traitement thermique et contrôle dimensionnel complet avant expédition, avec certificat matière 3.1 et rapport de mesure tridimensionnelle', 'completed' => false, 'operations' => [
                [$w - 6, $w + 3],     // déborde à gauche
                [$w + 50, $w + 66],   // déborde à droite
                [$w + 20, $w + 30],
            ]],
            ['number' => 'OF-2', 'description' => 'Bride DN150 inox', 'completed' => false, 'operations' => [
                // Chevauchements sur trois niveaux.
                [$w + 2, $w + 10],
                [$w + 4, $w + 12],
                [$w + 6, $w + 9],
                // Commence quand la première se termine : reprend sa piste.
                [$w + 10, $w + 14],
            ]],
            ['number' => 'of-3', 'description' => 'Perçage du bâti', 'completed' => false, 'operations' => [
                [$w + 14, $w + 20],
                [$w + 20, $w + 24],
                [$w + 40, $w + 45],
            ]],
            ['number' => 'OF-4', 'description' => null, 'completed' => false, 'operations' => []],
            ['number' => 'OF-12', 'description' => 'Bride 120 mm', 'completed' => false, 'operations' => [
                [$w - 20, $w + 90],   // déborde des deux côtés
                [$w + 8, $w + 16],
            ]],
            ['number' => 'OF-0125', 'description' => 'Support moteur soudé', 'completed' => false, 'operations' => [
                [$w + 1, $w + 5],
                [$w + 5, $w + 9],
                [$w + 30, $w + 38],
                [$w + 33, $w + 36],
                [$w - 40, $w - 30],   // entièrement avant la fenêtre
                [$w + 100, $w + 110], // entièrement après la fenêtre
            ]],
            ['number' => 'OF-7', 'description' => 'Carter de pompe (terminé)', 'completed' => true, 'operations' => [
                [$w + 1, $w + 6],
                [$w + 30, $w + 34],   // opération future d'un OF terminé
            ]],
            ['number' => 'OF-8', 'description' => 'Châssis soudé (terminé, sans opération)', 'completed' => true, 'operations' => []],
            ['number' => 'OF-21', 'description' => 'Couvercle de réducteur', 'completed' => false, 'operations' => [
                [$w + 36, $w + 42],
                [$w + 42, $w + 50],
                [$w + 45, $w + 48],
            ]],
        ];
    }

    /**
     * Identifiants des types utilisés : les types actifs existants, sinon
     * des types créés (ou repris s'ils existent, archivés compris).
     *
     * @return list<int>
     */
    private function operationTypes(): array
    {
        $active = OperationType::query()->active()->orderBy('id')->limit(4)->pluck('id')->all();
        if ($active !== []) {
            return $active;
        }

        $ids = [];
        foreach (self::DEFAULT_TYPES as $name => $color) {
            $ids[] = OperationType::query()->firstOrCreate(['name' => $name], ['color' => $color])->id;
        }

        return $ids;
    }

    /**
     * Tri naturel des numéros, insensible à la casse et aux accents (C-20 :
     * « OF-2 » avant « OF-10 », « of-3 » entre les deux).
     *
     * @param  list<array{number: string, description: string|null, completed: bool, operations: list<array{int, int}>}>  $orders
     * @return list<array{number: string, description: string|null, completed: bool, operations: list<array{int, int}>}>
     */
    private function naturallySorted(array $orders): array
    {
        usort($orders, fn (array $a, array $b): int => ManufacturingOrderPositions::compareNumbers($a['number'], $b['number']));

        return $orders;
    }
}
