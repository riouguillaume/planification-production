<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Http\Request;

/**
 * Confirmation du mot de passe (alias « password.confirm », C5 révisée le
 * 2026-12-22) : même contrôle que celui de Laravel.
 *
 * En plus, quand la demande interrompt l'envoi d'un formulaire, la saisie
 * est gardée en session : l'action n'est pas exécutée, et
 * PasswordConfirmedResponse rend le formulaire rempli après la confirmation.
 * Les mots de passe et les codes ne sont jamais gardés.
 */
class ConfirmPassword extends RequirePassword
{
    /**
     * Clé de session : saisie du formulaire interrompu.
     */
    public const PENDING_INPUT_KEY = 'auth.password_confirmation_input';

    private const EXCLUDED_INPUT = ['_token', '_method', 'password', 'password_confirmation', 'current_password', 'code', 'recovery_code'];

    public function __construct(ResponseFactory $responseFactory, UrlGenerator $urlGenerator)
    {
        // Laravel ne transmet le délai configuré qu'à sa propre classe.
        parent::__construct($responseFactory, $urlGenerator, (int) config('auth.password_timeout'));
    }

    /**
     * @param  Request  $request
     */
    public function handle($request, Closure $next, $redirectToRoute = null, $passwordTimeoutSeconds = null)
    {
        if (! $request->expectsJson() && $this->shouldConfirmPassword($request, $passwordTimeoutSeconds)) {
            // Une page consultée remplace un envoi abandonné auparavant.
            $request->isMethodSafe()
                ? $request->session()->forget(self::PENDING_INPUT_KEY)
                : $request->session()->put(self::PENDING_INPUT_KEY, $request->except(self::EXCLUDED_INPUT));
        }

        return parent::handle($request, $next, $redirectToRoute, $passwordTimeoutSeconds);
    }
}
