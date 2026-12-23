<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Fusion d'une fiche dans une personne liée (LR10). L'existence et l'état de
 * la personne choisie sont contrôlés sous verrou par MergePerson.
 */
class MergePersonRequest extends FormRequest
{
    public const UNAVAILABLE_TARGET_MESSAGE = 'Choisissez une personne active liée à un compte.';

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return ['target' => ['required', 'integer']];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['target.*' => self::UNAVAILABLE_TARGET_MESSAGE];
    }

    public function targetId(): int
    {
        return (int) $this->validated('target');
    }
}
