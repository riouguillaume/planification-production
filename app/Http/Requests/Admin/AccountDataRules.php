<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Validation\Rule;

/**
 * Règles communes des données d'un compte (C9) : nom, prénom, adresse
 * e-mail unique. Aucune autre donnée personnelle n'est demandée (critère 22).
 */
trait AccountDataRules
{
    /**
     * @return array<string, array<int, mixed>>
     */
    protected function accountDataRules(?User $ignore = null): array
    {
        $unique = Rule::unique(User::class, 'email');

        if ($ignore !== null) {
            $unique->ignore($ignore);
        }

        return [
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', $unique],
        ];
    }

    /**
     * Adresse en minuscules avant validation, pour un contrôle d'unicité
     * cohérent avec l'enregistrement (voir User::email()).
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'last_name' => 'nom',
            'first_name' => 'prénom',
            'email' => 'adresse e-mail',
            'role' => 'rôle',
        ];
    }

    /**
     * @return array{last_name: string, first_name: string, email: string}
     */
    public function accountData(): array
    {
        /** @var array{last_name: string, first_name: string, email: string} */
        return $this->safe()->only(['last_name', 'first_name', 'email']);
    }
}
