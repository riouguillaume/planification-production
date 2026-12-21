<?php

namespace App\Http\Requests\Admin;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Changement de rôle (C6). Le droit (UserPolicy::changeRole) est vérifié
 * avant la validation : un compte non autorisé reçoit un refus 403.
 */
class ChangeAccountRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('changeRole', $this->route('account'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(Role::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['role' => 'rôle'];
    }

    public function role(): Role
    {
        return Role::from($this->validated('role'));
    }
}
