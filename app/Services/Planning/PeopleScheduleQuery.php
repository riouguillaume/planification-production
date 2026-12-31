<?php

namespace App\Services\Planning;

use App\Models\HrEntry;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\Person;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lignes du planning des ressources humaines (spécification 002,
 * section 20) : les personnes qui ont au moins une opération ou une entrée RH
 * sur la période (LP5, LK6), dans l'ordre des listes du paramétrage, avec leurs
 * opérations et leurs entrées RH. Le filtre des OF terminés ne porte que sur
 * les opérations (LK5).
 *
 * @phpstan-type Bar array{item: Operation|HrEntry, start: int, end: int, continues_before: bool, continues_after: bool}
 * @phpstan-type Row array{person: Person, tracks: list<list<Bar>>}
 */
class PeopleScheduleQuery
{
    /**
     * Six requêtes au plus, dans un même instantané (voir PlanningWindowQuery).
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

        $overlapping = fn (Builder|HasMany $query) => $query->overlapping($start, $end);

        $people = DB::transaction(fn () => Person::query()
            ->where(fn (Builder $query) => $query->whereHas('operations', $shown)->orWhereHas('hrEntries', $overlapping))
            ->with([
                'operations' => $shown, 'operations.manufacturingOrder', 'operations.operationType',
                'hrEntries' => $overlapping, 'hrEntries.category',
            ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->orderBy('id')
            ->get());

        return $people
            ->map(fn (Person $person): array => [
                'person' => $person,
                'tracks' => $this->tracks($person->operations->toBase()->concat($person->hrEntries), $start, $end),
            ])
            ->all();
    }

    /**
     * Répartit opérations et entrées RH en pistes sans chevauchement, avec les règles
     * de la frise (resources/js/planning/stacking.js) : bornes tronquées à la
     * période, puis début le plus tôt, la plus longue d'abord, entrée RH avant opération,
     * identifiant.
     *
     * @param  Collection<int, Operation|HrEntry>  $items
     * @return list<list<Bar>>
     */
    private function tracks(Collection $items, int $start, int $end): array
    {
        $bars = $items
            ->map(fn (Operation|HrEntry $item): array => [
                'item' => $item,
                'start' => max($item->start_half_day, $start),
                'end' => min($item->end_half_day, $end),
                'continues_before' => $item->start_half_day < $start,
                'continues_after' => $item->end_half_day > $end,
            ])
            ->sort(fn (array $a, array $b): int => [$a['start'], $b['end'], $a['item'] instanceof Operation, $a['item']->id]
                <=> [$b['start'], $a['end'], $b['item'] instanceof Operation, $b['item']->id]);

        $tracks = [];

        foreach ($bars as $bar) {
            $free = array_find_key($tracks, fn (array $track): bool => end($track)['end'] <= $bar['start']);
            $tracks[$free ?? count($tracks)][] = $bar;
        }

        return $tracks;
    }
}
