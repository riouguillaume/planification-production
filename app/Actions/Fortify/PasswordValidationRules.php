<?php

namespace App\Actions\Fortify;

use Closure;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Règles d'un mot de passe choisi (activation, réinitialisation, changement,
 * page d'installation, commande d'administration).
 *
 * P3 : 12 caractères minimum, sans règle de composition (Password::defaults).
 * Longueur maximale de 72 octets : bcrypt ignore les octets suivants, un mot
 * de passe plus long serait accepté tronqué. La limite porte sur les octets
 * (UTF-8), un caractère accentué en comptant plusieurs.
 */
trait PasswordValidationRules
{
    public const PASSWORD_MAX_BYTES = 72;

    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array<int, Rule|Closure|array<mixed>|string>
     */
    protected function passwordRules(): array
    {
        return [
            'required',
            'string',
            Password::default(),
            function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && strlen($value) > self::PASSWORD_MAX_BYTES) {
                    $fail('Le champ :attribute ne doit pas dépasser '.self::PASSWORD_MAX_BYTES
                        .' octets (environ '.self::PASSWORD_MAX_BYTES.' caractères sans accent).');
                }
            },
            'confirmed',
        ];
    }
}
