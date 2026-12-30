<?php

namespace App\Services\Planning;

use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\Person;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lignes du planning des ressources humaines (spécification 002,
 * section 20) : les personnes affectées à au moins une opération de la
 * période (LP5), dans l'ordre des listes du paramétrage, et leurs opérations.
 *
 * @phpstan-type Bar array{operation: Operation, start: int, end: int, continues_before: bool, continues_after: bool}
 * @phpstan-type Row array{person: Person, tracks: list<list<Bar>>}
 */
class PeopleScheduleQuery
{
    /**
     * Quatre requêtes, dans un même instantané (voir PlanningWindowQuery).
     *
     * @return list<Row>
     */
    public function get(int $start, int $end, bool $onlyCompleted): array
    {
        $shown = fn (Builder|BelongsToMany $query) => $query
            ->overlapping($start, $end)
            ->whereIn('manufacturing_order_id', ManufacturingOrder::query()
                ->when($onlyCompleted, fn ($orders) => $orders->completed(), fn ($orders) => $orders->open())
                ->select('id'));

        $people = DB::transaction(fn () => Person::query()
            ->whereHas('operations', $shown)
            ->with(['operations' => $shown, 'operations.manufacturingOrder', 'operations.operationType'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get());

        return $people
            ->map(fn (Person $person): array => [
                'person' => $person,
                'tracks' => $this->tracks($person->operations, $start, $end),
            ])
            ->all();
    }

    /**
     * Répartit les opérations en pistes sans chevauchement, avec les règles
     * de la frise (resources/js/planning/stacking.js) : bornes tronquées à la
     * période, puis début le plus tôt, la plus longue d'abord, identifiant.
     *
     * @param  Collection<int, Operation>  $operations
     * @return list<list<Bar>>
     */
    private function tracks(Collection $operations, int $start, int $end): array
    {
        $bars = $operations
            ->map(fn (Operation $operation): array => [
                'operation' => $operation,
                'start' => max($operation->start_half_day, $start),
                'end' => min($operation->end_half_day, $end),
                'continues_before' => $operation->start_half_day < $start,
                'continues_after' => $operation->end_half_day > $end,
            ])
            ->sort(fn (array $a, array $b): int => [$a['start'], $b['end'], $a['operation']->id] <=> [$b['start'], $a['end'], $b['operation']->id]);

        $tracks = [];

        foreach ($bars as $bar) {
            $free = array_find_key($tracks, fn (array $track): bool => end($track)['end'] <= $bar['start']);
            $tracks[$free ?? count($tracks)][] = $bar;
        }

        return $tracks;
    }
}
