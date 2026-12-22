<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Double authentification obligatoire (E3, P4, critère 2), à refus par défaut.
 *
 * - Compte connecté sans TOTP confirmé : seules les routes de la liste
 *   blanche sont accessibles (enrôlement, confirmation du mot de passe,
 *   déconnexion) ; toute autre requête est renvoyée vers l'enrôlement.
 * - Compte connecté avec TOTP confirmé : les routes Fortify qui
 *   désactiveraient ou remplaceraient son TOTP sont refusées. Seul un
 *   administrateur réinitialise la double authentification d'un compte (P5).
 *
 * Toute nouvelle route accessible sans TOTP doit être ajoutée explicitement
 * à ALLOWED_WITHOUT_TWO_FACTOR (ADR 0007).
 */
class EnforceTwoFactor
{
    /**
     * Routes accessibles à un compte connecté qui n'a pas encore confirmé son TOTP.
     */
    public const ALLOWED_WITHOUT_TWO_FACTOR = [
        'two-factor.setup',
        'two-factor.enable',
        'two-factor.confirm',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'password.confirm',
        'password.confirm.store',
        'password.confirmation',
        'logout',
    ];

    /**
     * Routes refusées à un compte dont le TOTP est confirmé.
     * two-factor.enable avec « force » remplacerait le secret sans nouvelle
     * confirmation ; two-factor.qr-code et two-factor.secret-key exposeraient
     * le secret en cours ; two-factor.recovery-codes relirait les codes de
     * secours sans trace au journal, alors qu'ils ne sont montrés qu'une fois.
     */
    public const FORBIDDEN_WITH_TWO_FACTOR = [
        'two-factor.disable',
        'two-factor.enable',
        'two-factor.qr-code',
        'two-factor.secret-key',
        'two-factor.recovery-codes',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            return $next($request);
        }

        $routeName = $request->route()?->getName();

        if ($user->hasConfirmedTwoFactor()) {
            if (in_array($routeName, self::FORBIDDEN_WITH_TWO_FACTOR, true)) {
                abort(Response::HTTP_FORBIDDEN);
            }

            return $next($request);
        }

        if (in_array($routeName, self::ALLOWED_WITHOUT_TWO_FACTOR, true)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(Response::HTTP_FORBIDDEN);
        }

        return redirect()->route('two-factor.setup');
    }
}
