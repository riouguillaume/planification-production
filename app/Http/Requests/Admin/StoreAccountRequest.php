<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Création d'un compte (C9, critère 22). Le droit d'attribuer le rôle
 * demandé (P12) est vérifié par le contrôleur après validation.
 */
class StoreAccountRequest extends FormRequest
{
    use AccountDataRules;

    public function authorize(): bool
    {
        return $this->user()->can('create', User::class);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            ...$this->accountDataRules(),
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }

    public function role(): Role
    {
        return Role::from($this->validated('role'));
    }
}
