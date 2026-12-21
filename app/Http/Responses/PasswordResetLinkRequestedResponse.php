<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réponse unique au formulaire « mot de passe oublié » (P8, critère 7, Q2).
 *
 * Identique que le compte existe ou non, qu'il soit non activé, désactivé,
 * ou qu'une demande récente bloque un nouvel envoi : la réponse ne révèle
 * jamais l'existence ni l'état d'un compte.
 */
class PasswordResetLinkRequestedResponse implements FailedPasswordResetLinkRequestResponse, SuccessfulPasswordResetLinkRequestResponse
{
    public static function message(): string
    {
        $minutes = (int) config('auth.passwords.'.config('fortify.passwords').'.expire');

        return 'Si cette adresse correspond à un compte, un lien de réinitialisation '
            ."valable {$minutes} minutes vient de lui être envoyé.";
    }

    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        return $request->wantsJson()
            ? new JsonResponse(['message' => self::message()], Response::HTTP_OK)
            : back()->with('status', self::message());
    }
}
