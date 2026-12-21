<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Modification du nom, du prénom et de l'adresse e-mail d'un compte (R3).
 */
class UpdateAccountRequest extends FormRequest
{
    use AccountDataRules;

    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('account'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $account */
        $account = $this->route('account');

        return $this->accountDataRules($account);
    }
}
