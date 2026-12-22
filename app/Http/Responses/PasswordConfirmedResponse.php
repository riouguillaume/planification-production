<?php

namespace App\Http\Responses;

use App\Http\Middleware\ConfirmPassword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * Réponse à une confirmation du mot de passe réussie.
 *
 * Si la demande avait interrompu l'envoi d'un formulaire, l'action n'a pas
 * été exécutée : l'utilisateur retrouve la page avec sa saisie et un message
 * l'invitant à la valider de nouveau.
 */
class PasswordConfirmedResponse implements PasswordConfirmedResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        $input = $request->session()->pull(ConfirmPassword::PENDING_INPUT_KEY);
        $response = redirect()->intended(Fortify::redirects('password-confirmation'));

        return is_array($input)
            ? $response->withInput($input)->with('status', "Mot de passe confirmé. L'action n'a pas encore été exécutée : validez-la de nouveau.")
            : $response;
    }
}
