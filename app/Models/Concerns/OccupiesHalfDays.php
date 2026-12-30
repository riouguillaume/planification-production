<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * Élément du planning occupant l'intervalle [start_half_day, end_half_day[ de
 * demi-journées : opération et entrée RH.
 */
trait OccupiesHalfDays
{
    /**
     * Éléments qui chevauchent l'intervalle [start, end[ de demi-journées.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function overlapping(Builder $query, int $start, int $end): void
    {
        $query->where('start_half_day', '<', $end)->where('end_half_day', '>', $start);
    }
}
