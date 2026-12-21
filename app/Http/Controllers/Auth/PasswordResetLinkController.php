<?php

namespace App\Http\Controllers\Auth;

use App\Http\Responses\PasswordResetLinkRequestedResponse;
use App\Models\User;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController as FortifyPasswordResetLinkController;
use Laravel\Fortify\Http\Requests\SendPasswordResetLinkRequest;
use Throwable;

/**
 * Demande de lien « mot de passe oublié » (P8, C3, Q2, critère 7).
 *
 * Remplace le contrôleur de Fortify (liaison dans FortifyServiceProvider)
 * pour trois raisons :
 * - seul un compte activé et non désactivé reçoit un lien ; pour les autres,
 *   aucun jeton n'est créé et aucun e-mail n'est envoyé (Q2) ;
 * - l'e-mail est envoyé après la réponse HTTP (ADR 0006), ce qui évite
 *   aussi qu'un temps d'envoi SMTP révèle l'existence du compte ;
 * - la réponse est toujours la même (PasswordResetLinkRequestedResponse).
 *
 * Le broker garde ses protections : jeton haché, 60 minutes, usage unique,
 * un seul envoi par minute et par compte, durée de traitement constante.
 */
class PasswordResetLinkController extends FortifyPasswordResetLinkController
{
    public function store(SendPasswordResetLinkRequest $request): Responsable
    {
        $email = Str::lower((string) $request->input(Fortify::email()));

        $this->broker()->sendResetLink(
            [
                Fortify::email() => $email,
                // Restreint la recherche du compte aux comptes autorisés à se connecter.
                'eligible' => fn (Builder $query) => $query->authenticatable(),
            ],
            function (User $user, #[\SensitiveParameter] string $token): void {
                defer(function () use ($user, $token): void {
                    try {
                        $user->sendPasswordResetNotification($token);
                    } catch (Throwable $exception) {
                        // Envoi non relancé automatiquement (ADR 0006) : l'erreur est journalisée.
                        report($exception);
                    }
                });
            },
        );

        return new PasswordResetLinkRequestedResponse;
    }
}
