<?php

namespace App\Services\Planning;

use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lecture d'une fenêtre de la frise (conception du lot C, § 3.2).
 *
 * Trois requêtes, sans N+1, dans une même transaction en lecture : InnoDB
 * (REPEATABLE READ) les sert depuis un même instantané, de sorte qu'aucune
 * opération ne référence un OF ou un type absent de la réponse.
 */
class PlanningWindowQuery
{
    /**
     * Nombre de demi-journées affichées : cinq semaines (C-3).
     */
    public const LENGTH = 70;

    /**
     * @return array{
     *     manufacturing_orders: Collection<int, ManufacturingOrder>,
     *     operations: Collection<int, Operation>,
     *     operation_types: Collection<int, OperationType>
     * }
     */
    public function get(int $start, bool $includeCompleted): array
    {
        $end = $start + self::LENGTH;

        return DB::transaction(function () use ($start, $end, $includeCompleted): array {
            // Tous les OF, terminés compris (filtre et recherche côté client).
            $orders = ManufacturingOrder::query()
                ->withCount('operations')
                ->inDisplayOrder()
                ->get();

            $operations = Operation::query()
                ->overlapping($start, $end)
                ->when(! $includeCompleted, fn ($query) => $query->whereIn(
                    'manufacturing_order_id',
                    ManufacturingOrder::query()->open()->select('id'),
                ))
                ->orderBy('start_half_day')
                ->orderBy('id')
                ->get(['id', 'manufacturing_order_id', 'operation_type_id', 'start_half_day', 'end_half_day', 'version']);

            // Tous les types actifs (palette, LD1) et les types archivés
            // référencés par les opérations renvoyées (C-42), avec leur nom
            // et leur couleur actuels (C-8), triés par nom (lots D et E, § 2).
            $referencedTypeIds = $operations->pluck('operation_type_id')->unique()->values();
            $types = OperationType::query()
                ->where(fn ($query) => $query
                    ->whereNull('archived_at')
                    ->when($referencedTypeIds->isNotEmpty(), fn ($query) => $query->orWhereIn('id', $referencedTypeIds)))
                ->orderBy('name')
                ->orderBy('id')
                ->get();

            return [
                'manufacturing_orders' => $orders,
                'operations' => $operations,
                'operation_types' => $types,
            ];
        });
    }
}
