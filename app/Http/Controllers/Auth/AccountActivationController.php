<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Accounts\ActivateAccount;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ActivateAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Page d'activation de compte (P2, C2, critère 15) : le titulaire choisit
 * son mot de passe grâce au lien reçu par e-mail, puis se connecte et
 * configure sa double authentification (P4).
 */
class AccountActivationController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.activate-account', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(ActivateAccountRequest $request, ActivateAccount $activate): RedirectResponse
    {
        $activated = $activate(
            $request->validated('email'),
            $request->validated('token'),
            $request->validated('password'),
        );

        // Même message pour un lien expiré, déjà utilisé, remplacé ou
        // présenté pour un compte déjà activé ou désactivé.
        if (! $activated) {
            throw ValidationException::withMessages([
                'email' => "Ce lien d'activation est invalide ou a expiré. Demandez-en un nouveau à un administrateur.",
            ]);
        }

        return redirect()->route('login')
            ->with('status', 'Votre compte est activé. Connectez-vous pour configurer la double authentification.');
    }
}
