<?php

namespace App\Http\Requests\Planning;

use App\Support\HalfDay;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Lecture d'une fenêtre de la frise (conception du lot C, § 3.2).
 * Tous les rôles y ont droit (G1) : l'accès est contrôlé par le middleware
 * auth et les contrôles globaux (compte actif, TOTP).
 *
 * - start : début de la fenêtre, facultatif (défaut : lundi matin de la
 *   semaine courante à Paris, C-4) ; un lundi matin, donc un multiple de 14.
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
            'start' => ['bail', 'sometimes', 'integer', 'multiple_of:'.HalfDay::PER_WEEK, 'between:'.-self::START_LIMIT.','.self::START_LIMIT],
            'completed' => ['sometimes', 'in:0,1'],
        ];
    }

    public function windowStart(): int
    {
        return $this->has('start') ? (int) $this->validated('start') : HalfDay::currentWeekStart();
    }

    public function includeCompleted(): bool
    {
        return $this->validated('completed', '0') === '1';
    }
}
