<?php

namespace App\Http\Requests\Planning;

use App\Enums\PlanningView;
use App\Support\HalfDay;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Lecture d'une fenêtre de la frise (conception du lot C, § 3.2).
 * Tous les rôles y ont droit (G1) : l'accès est contrôlé par le middleware
 * auth et les contrôles globaux (compte actif, TOTP).
 *
 * - view : day, week ou month (défaut : month, section 17).
 * - start : une demi-journée quelconque de la période voulue, facultative
 *   (défaut : le jour courant à Paris, C-4). Le serveur renvoie la période
 *   entière de la vue qui la contient.
 * - completed : 1 pour inclure les opérations des OF terminés (filtre
 *   « Afficher les OF terminés »), 0 par défaut.
 */
class PlanningWindowRequest extends FormRequest
{
    /**
     * Borne de sécurité de la navigation (environ 1 370 ans de part et
     * d'autre de l'origine) : la navigation n'a pas de borne pratique (QC3).
     */
    public const START_LIMIT = 1_000_000;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'view' => ['sometimes', Rule::enum(PlanningView::class)],
            'start' => ['bail', 'sometimes', 'integer', 'between:'.-self::START_LIMIT.','.self::START_LIMIT],
            'completed' => ['sometimes', 'in:0,1'],
        ];
    }

    /**
     * Période demandée, [début, fin[ en demi-journées.
     *
     * @return array{int, int}
     */
    public function period(): array
    {
        $view = $this->enum('view', PlanningView::class) ?? PlanningView::Month;

        return $view->periodContaining($this->has('start') ? (int) $this->validated('start') : HalfDay::today());
    }

    public function includeCompleted(): bool
    {
        return $this->validated('completed', '0') === '1';
    }
}
