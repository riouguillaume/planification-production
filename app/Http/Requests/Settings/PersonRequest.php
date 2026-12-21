<?php

namespace App\Http\Requests\Settings;

use App\Rules\SingleLinePrintableText;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Création et modification d'une personne (E14 ter, A6, QA11, QA12) : nom
 * et prénom obligatoires, 100 caractères chacun. Homonymes autorisés (A4).
 * Tous les rôles y ont droit (A9, G1).
 */
class PersonRequest extends FormRequest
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
        return [
            'last_name' => ['bail', 'required', 'string', 'max:100', new SingleLinePrintableText],
            'first_name' => ['bail', 'required', 'string', 'max:100', new SingleLinePrintableText],
        ];
    }

    /**
     * @return array{last_name: string, first_name: string}
     */
    public function personData(): array
    {
        return [
            'last_name' => $this->validated('last_name'),
            'first_name' => $this->validated('first_name'),
        ];
    }
}
