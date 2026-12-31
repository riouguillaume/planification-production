<?php

namespace App\Services\Planning;

use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\Machine;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\Person;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lecture d'une fenêtre de la frise (conception du lot C, § 3.2).
 *
 * Dix requêtes au plus, sans N+1 (OF, opérations, affectations des
 * personnes et des machines, types, entrées
 * et catégories RH, personnes, leurs comptes, machines),
 * dans une même transaction en lecture : InnoDB (REPEATABLE READ) les sert depuis un même instantané, de
 * sorte qu'aucune opération ne référence un OF, un type, une personne ou
 * une machine absents de la réponse.
 */
class PlanningWindowQuery
{
    /**
     * Opérations recoupant [$start, $end[ (demi-journées) et tous les OF.
     *
     * @return array{
     *     manufacturing_orders: Collection<int, ManufacturingOrder>,
     *     operations: Collection<int, Operation>,
     *     operation_types: Collection<int, OperationType>,
     *     hr_entries: Collection<int, HrEntry>,
     *     hr_categories: Collection<int, HrCategory>,
     *     people: Collection<int, Person>,
     *     machines: Collection<int, Machine>
     * }
     */
    public function get(int $start, int $end, bool $includeCompleted): array
    {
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
                ->get(['id', 'manufacturing_order_id', 'operation_type_id', 'start_half_day', 'end_half_day', 'comment', 'version']);

            // Affectations (lot E) : identifiants seuls, une requête par
            // table pivot pour toutes les opérations.
            $operationIds = $operations->modelKeys();
            $peopleIds = $this->assignedIds('operation_person', 'person_id', $operationIds);
            $machineIds = $this->assignedIds('machine_operation', 'machine_id', $operationIds);
            $operations->each(fn (Operation $operation) => $operation->withAssignedIds(
                $peopleIds[$operation->id] ?? [],
                $machineIds[$operation->id] ?? [],
            ));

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

            // Entrées RH de la période (section 21), quel que soit le filtre des
            // OF terminés (LK5), et catégories, sur le modèle des types.
            $hrEntries = HrEntry::query()
                ->overlapping($start, $end)
                ->orderBy('start_half_day')
                ->orderBy('id')
                ->get(['id', 'person_id', 'hr_category_id', 'start_half_day', 'end_half_day', 'version']);
            $hrCategories = HrCategory::query()
                ->whereNull('archived_at')
                ->orWhereIn('id', $hrEntries->pluck('hr_category_id')->unique()->values())
                ->orderBy('name')
                ->orderBy('id')
                ->get();

            // Personnes actives, et inactives affectées à une opération ou
            // une entrée RH renvoyée (ADR 0014), comme les types archivés ci-dessus.
            $referencedPeople = array_flip(array_merge($hrEntries->pluck('person_id')->all(), ...array_values($peopleIds)));

            // Toutes les ressources, affectées ou non (tableau des
            // ressources et fenêtre « Opération », LE1, LE3), dans l'ordre
            // des listes du paramétrage (QA10).
            $people = Person::query()
                ->with('user:id,role,deactivated_at')
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->orderBy('id')
                ->get(['id', 'user_id', 'last_name', 'first_name'])
                ->filter(fn (Person $person): bool => $person->isActive() || isset($referencedPeople[$person->id]))
                ->values();

            $machines = Machine::query()
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'description']);

            return [
                'manufacturing_orders' => $orders,
                'operations' => $operations,
                'operation_types' => $types,
                'hr_entries' => $hrEntries,
                'hr_categories' => $hrCategories,
                'people' => $people,
                'machines' => $machines,
            ];
        });
    }

    /**
     * Identifiants des ressources affectées, triés, par opération. Lecture
     * directe de la table pivot, sans modèle Eloquent : avec le jeu de
     * volume, leur création représentait l'essentiel du temps de réponse.
     *
     * @param  list<int>  $operationIds
     * @return array<int, list<int>>
     */
    private function assignedIds(string $table, string $column, array $operationIds): array
    {
        $ids = [];

        foreach (DB::table($table)->whereIntegerInRaw('operation_id', $operationIds)->orderBy($column)->get(['operation_id', $column]) as $row) {
            $ids[(int) $row->operation_id][] = (int) $row->{$column};
        }

        return $ids;
    }
}
