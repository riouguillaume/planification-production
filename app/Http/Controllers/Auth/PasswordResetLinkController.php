<?php

namespace App\Http\Controllers\Auth;

use App\Http\Responses\PasswordResetLinkRequestedResponse;
use App\Models\User;
use Illuminate\Contracts\Support\Responsable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\RateLimiter;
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
 *
 * Durcissement technique : 5 demandes par minute et par adresse IP. Au-delà,
 * la demande est ignorée avec la même réponse, pour ne rien révéler.
 */
class PasswordResetLinkController extends FortifyPasswordResetLinkController
{
    public const MAX_REQUESTS_PER_IP = 5;

    private const DECAY_SECONDS = 60;

    public function store(SendPasswordResetLinkRequest $request): Responsable
    {
        $ipKey = 'forgot-password-ip|'.$request->ip();

        if (RateLimiter::tooManyAttempts($ipKey, self::MAX_REQUESTS_PER_IP)) {
            return new PasswordResetLinkRequestedResponse;
        }

        RateLimiter::hit($ipKey, self::DECAY_SECONDS);

        $email = Str::lower((string) $request->input(Fortify::email()));

        $this->broker()->sendResetLink(
            [
                Fortify::email() => $email,
                // Restreint la recherche aux comptes activés et non désactivés (Q2),
                // y compris un compte dont le mot de passe a été invalidé (R5).
                'eligible' => fn (Builder $query) => $query->eligibleForPasswordReset(),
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
