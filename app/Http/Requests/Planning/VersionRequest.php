<?php

namespace App\Http\Requests\Planning;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Action sans saisie sur un OF (terminer, rouvrir, supprimer) : seule la
 * version affichée est transmise (concurrence optimiste, G8, LC8, C-26).
 * Tous les rôles y ont droit (G1).
 */
class VersionRequest extends FormRequest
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
        return ['version' => self::versionRules()];
    }

    /**
     * Règles de la version affichée, partagées avec la modification d'un OF.
     *
     * @return list<string>
     */
    public static function versionRules(): array
    {
        return ['required', 'integer', 'min:1', 'max:4294967295'];
    }

    public function displayedVersion(): int
    {
        return (int) $this->validated('version');
    }
}
