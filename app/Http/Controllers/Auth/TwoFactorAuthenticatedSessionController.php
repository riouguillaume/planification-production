<?php

namespace App\Http\Controllers\Auth;

use App\Services\AuditLogger;
use App\Services\TwoFactorAccountRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController as FortifyTwoFactorAuthenticatedSessionController;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;
use Symfony\Component\HttpFoundation\Response;

/**
 * Étape TOTP de la connexion (remplace le contrôleur de Fortify, liaison
 * dans FortifyServiceProvider).
 *
 * Ajoute la limite par compte seul (D3, critère 24) : un compte qui a
 * accumulé trop d'échecs voit ses nouvelles tentatives refusées, avant
 * toute vérification du code. Le blocage est journalisé une fois par
 * fenêtre de blocage (A1). Les échecs sont comptés à l'événement
 * TwoFactorAuthenticationFailed (App\Listeners\RecordAuthenticationEvents).
 *
 * Recrée aussi le jeton « Rester connecté » lorsque la case est cochée (M1).
 */
class TwoFactorAuthenticatedSessionController extends FortifyTwoFactorAuthenticatedSessionController
{
    public function store(TwoFactorLoginRequest $request)
    {
        $user = $request->challengedUser();
        $limiter = app(TwoFactorAccountRateLimiter::class);

        if ($limiter->tooManyFailures($user)) {
            $seconds = $limiter->availableIn($user);

            app(AuditLogger::class)->recordLockout($limiter->key($user), $seconds, $user, 'two_factor_account');

            return self::lockedResponse($request, $seconds);
        }

        // M1 : connexion avec « Rester connecté » coché, nouveau jeton.
        // L'indicateur ne sert que si le code est accepté et la connexion
        // ouverte. La session est lue sans être vidée (TwoFactorLoginRequest::
        // remember() retire la valeur) pour qu'un code erroné ne fasse pas
        // perdre le choix de l'utilisateur à la tentative suivante.
        if ($request->session()->get('login.remember', false)) {
            $user->renewRememberTokenAtLogin();
        }

        return parent::store($request);
    }

    /**
     * Réponse à une tentative de code TOTP bloquée, commune à la limite par
     * compte seul (D3) et au limiteur « two-factor » compte + IP (C4).
     *
     * @param  array<string, mixed>  $headers
     */
    public static function lockedResponse(Request $request, int $seconds, array $headers = []): JsonResponse|RedirectResponse
    {
        $message = trans('auth.throttle', [
            'seconds' => $seconds,
            'minutes' => (int) ceil($seconds / 60),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS, $headers);
        }

        return redirect()->route('two-factor.login')->withErrors(['code' => $message]);
    }
}
