<?php

namespace App\Http\Requests\Planning;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Création d'une entrée RH (section 21, LK3). Tous les rôles y ont droit,
 * décision de l'utilisateur : pour la restreindre, ajouter une Policy appelée par
 * les trois méthodes de HrEntryController.
 */
class StoreHrEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['person_id' => ['bail', 'required', 'integer', 'min:1'], ...HrEntryRules::categoryAndPeriod($this->input('start'))];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return HrEntryRules::attributes();
    }
}
