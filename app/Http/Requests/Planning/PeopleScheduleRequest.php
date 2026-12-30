<?php

namespace App\Http\Requests\Planning;

use App\Enums\PlanningView;
use Illuminate\Validation\Rule;

/**
 * Export PDF du planning des ressources humaines (spécification 002,
 * section 20) : mêmes paramètres que la lecture de la frise, mais la vue est
 * obligatoire et limitée au jour et à la semaine (LP2).
 *
 * completed : comme la bascule « OF terminés » de la frise (E2 bis), 1 ne
 * retient que les OF terminés, 0 (défaut) que les OF en cours (LP6).
 */
class PeopleScheduleRequest extends PlanningWindowRequest
{
    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'view' => ['required', Rule::enum(PlanningView::class)->only([PlanningView::Day, PlanningView::Week])],
        ];
    }

    public function view(): PlanningView
    {
        return PlanningView::from($this->validated('view'));
    }

    public function onlyCompleted(): bool
    {
        return $this->includeCompleted();
    }
}
