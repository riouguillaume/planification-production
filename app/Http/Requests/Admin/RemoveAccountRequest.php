<?php

namespace App\Http\Requests\Admin;

use App\Enums\AccountRemovalMode;
use App\Models\User;
use App\Rules\CurrentPassword;
use App\Services\CurrentPasswordVerifier;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Confirmation de la suppression d'un compte (ADR 0015) : adresse e-mail du
 * compte à ressaisir, mot de passe de l'auteur demandé à chaque fois, et mode
 * annoncé par la page (revérifié par RemoveAccount).
 */
class RemoveAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('remove', $this->route('account'));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(Str::trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var User $account */
        $account = $this->route('account');

        return [
            'mode' => ['required', Rule::enum(AccountRemovalMode::class)],
            'email' => ['required', 'string', Rule::in([$account->email])],
            'password' => ['bail', 'required', 'string', new CurrentPassword(CurrentPasswordVerifier::ACCOUNT_REMOVAL)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['email.in' => "L'adresse saisie n'est pas celle du compte à supprimer."];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['email' => 'adresse e-mail', 'password' => 'mot de passe'];
    }

    /**
     * Saisie refusée : toujours la page de suppression, où chaque message est affiché
     * sous son champ, même si le formulaire a été envoyé depuis la fenêtre
     * ouverte sur la page du compte (resources/js/dialogs.js).
     */
    protected function getRedirectUrl(): string
    {
        return route('admin.accounts.remove', $this->route('account'));
    }

    public function mode(): AccountRemovalMode
    {
        return AccountRemovalMode::from($this->validated('mode'));
    }
}
