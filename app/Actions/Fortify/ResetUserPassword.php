<?php

namespace App\Actions\Fortify;

use App\Actions\Accounts\CloseAccountSessions;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Fortify;

/**
 * Enregistre le mot de passe choisi via un lien de réinitialisation (P8) :
 * lien « mot de passe oublié » ou lien envoyé après une réinitialisation
 * du TOTP (R5, M4).
 *
 * Appelée par le broker après vérification du jeton (60 minutes, usage
 * unique). Aucune session n'est ouverte : la connexion suivante exige
 * toujours le code TOTP (P8).
 *
 * M2 : toutes les sessions du compte sont fermées et « Rester connecté »
 * est annulé sur tous les appareils (nouveau jeton). La réinitialisation
 * est journalisée (auth.password_reset) par
 * App\Listeners\RecordAuthenticationEvents ; la fermeture des sessions qui
 * en découle n'a pas d'entrée propre, comme pour la désactivation (D2).
 */
class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private readonly CloseAccountSessions $closeSessions) {}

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
        $this->refuseUnless($user->isEligibleForPasswordReset());

        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        DB::transaction(function () use ($user, $input): void {
            // Relu sous verrou : désactivé, anonymisé ou doté d'une autre adresse
            // depuis la vérification du jeton, il ne reçoit pas de mot de passe.
            $current = User::query()->lockForUpdate()->find($user->getKey());
            $this->refuseUnless($current?->isEligibleForPasswordReset() === true && $current->email === $user->email);

            $user->forceFill([
                'password' => Hash::make($input['password']),
            ])->save();

            $this->closeSessions->terminate($user);
        });
    }

    private function refuseUnless(bool $allowed): void
    {
        if (! $allowed) {
            throw ValidationException::withMessages([
                Fortify::email() => [trans('passwords.token')],
            ]);
        }
    }
}
