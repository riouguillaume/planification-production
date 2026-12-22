<?php

namespace App\Http\Responses;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réponse à une connexion par mot de passe sans étape TOTP.
 *
 * Fortify ne l'utilise que pour un compte qui n'a pas encore confirmé son
 * TOTP (sinon la connexion passe par l'étape TOTP et TwoFactorLoginResponse).
 * Le compte est dirigé vers l'enrôlement (P4). La connexion ne vaut pas
 * confirmation du mot de passe (C5, révisée le 2026-12-22) : la page
 * d'enrôlement, qui expose le secret, la demande.
 */
class LoginResponse implements LoginResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->hasConfirmedTwoFactor()) {
            return $request->wantsJson()
                ? new JsonResponse(['two_factor' => false])
                : redirect()->route('two-factor.setup');
        }

        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false])
            : redirect()->intended(Fortify::redirects('login'));
    }
}
