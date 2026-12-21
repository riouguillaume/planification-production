<?php

namespace App\Http\Controllers\Auth;

use App\Enums\AuditEvent;
use App\Services\AuditLogger;
use App\Services\TwoFactorAccountRateLimiter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticatedSessionController as FortifyTwoFactorAuthenticatedSessionController;
use Laravel\Fortify\Http\Requests\TwoFactorLoginRequest;
use Symfony\Component\HttpFoundation\Response;

/**
 * Étape TOTP de la connexion (remplace le contrôleur de Fortify, liaison
 * dans FortifyServiceProvider).
 *
 * Ajoute la limite par compte seul (D3, critère 24) : un compte qui a
 * accumulé trop d'échecs voit ses nouvelles tentatives refusées, avant
 * toute vérification du code, et chaque refus est journalisé. Les échecs
 * sont comptés à l'événement TwoFactorAuthenticationFailed.
 */
class TwoFactorAuthenticatedSessionController extends FortifyTwoFactorAuthenticatedSessionController
{
    public function store(TwoFactorLoginRequest $request)
    {
        $user = $request->challengedUser();
        $limiter = app(TwoFactorAccountRateLimiter::class);

        if ($limiter->tooManyFailures($user)) {
            app(AuditLogger::class)->record(AuditEvent::Lockout, null, $user, ['reason' => 'two_factor_account']);

            return $this->lockedResponse($request, $limiter->availableIn($user));
        }

        return parent::store($request);
    }

    private function lockedResponse(TwoFactorLoginRequest $request, int $seconds): JsonResponse|RedirectResponse
    {
        $message = trans('auth.throttle', [
            'seconds' => $seconds,
            'minutes' => (int) ceil($seconds / 60),
        ]);

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], Response::HTTP_TOO_MANY_REQUESTS);
        }

        return redirect()->route('two-factor.login')->withErrors(['code' => $message]);
    }
}
