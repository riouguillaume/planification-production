<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Fortify;

/**
 * Enregistre le mot de passe choisi via un lien « mot de passe oublié » (P8).
 *
 * Appelée par le broker après vérification du jeton (60 minutes, usage
 * unique). Fortify renouvelle ensuite le jeton « Rester connecté » et
 * n'ouvre aucune session : la connexion suivante exige toujours le code
 * TOTP (P8).
 */
class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function reset(User $user, array $input): void
    {
        // Q2 : un compte non activé ou désactivé ne peut pas réinitialiser
        // son mot de passe, même avec un jeton émis avant sa désactivation.
        // Le message est celui d'un lien invalide, sans révéler l'état du compte.
        // Un mot de passe invalidé par une réinitialisation du TOTP (R5) se
        // remplace par ce même lien.
        if (! $user->isEligibleForPasswordReset()) {
            throw ValidationException::withMessages([
                Fortify::email() => [trans('passwords.token')],
            ]);
        }

        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $user->forceFill([
            'password' => Hash::make($input['password']),
        ])->save();
    }
}
