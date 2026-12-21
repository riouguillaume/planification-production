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
 * Le mot de passe venant d'être saisi, la session est marquée comme
 * confirmée pour ne pas le redemander pendant l'enrôlement, puis le compte
 * est dirigé vers l'enrôlement (P4).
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
            $request->session()->passwordConfirmed();

            return $request->wantsJson()
                ? new JsonResponse(['two_factor' => false])
                : redirect()->route('two-factor.setup');
        }

        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false])
            : redirect()->intended(Fortify::redirects('login'));
    }
}
