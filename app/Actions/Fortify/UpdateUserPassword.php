<?php

namespace App\Actions\Fortify;

use App\Actions\Accounts\CloseAccountSessions;
use App\Models\User;
use App\Rules\CurrentPassword;
use App\Services\CurrentPasswordVerifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

/**
 * Changement de son propre mot de passe (R8), route PUT user/password.
 *
 * M2 : les autres sessions du compte sont fermées et « Rester connecté »
 * est annulé sur tous les appareils (nouveau jeton) ; la session en cours
 * reste ouverte, sous un nouvel identifiant (S3) : un cookie déjà copié ne
 * vaut plus rien. Le changement est journalisé (auth.password_changed) par
 * App\Listeners\RecordAuthenticationEvents ; la fermeture des sessions qui
 * en découle n'a pas d'entrée propre, comme pour la désactivation (D2).
 */
class UpdateUserPassword implements UpdatesUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private readonly CloseAccountSessions $closeSessions) {}

    /**
     * Validate and update the user's password.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            'current_password' => [
                'bail', 'required', 'string',
                new CurrentPassword(CurrentPasswordVerifier::CHANGE, 'The provided password does not match your current password.'),
            ],
            'password' => $this->passwordRules(),
        ])->validateWithBag('updatePassword');

        // Session de la requête en cours, conservée. Fortify n'appelle cette
        // action que depuis son contrôleur, donc avec une session ; sans
        // session, toutes les sessions du compte sont fermées.
        $session = request()->hasSession() ? request()->session() : null;
        $currentSessionId = $session?->getId();

        DB::transaction(function () use ($user, $input, $currentSessionId): void {
            $user->forceFill([
                'password' => Hash::make($input['password']),
            ])->save();

            $this->closeSessions->terminate($user, $currentSessionId);
        });

        $session?->regenerate(destroy: true);
    }
}
