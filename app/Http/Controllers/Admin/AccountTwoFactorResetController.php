<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Accounts\ResetAccountTwoFactor;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Réinitialisation de la double authentification d'un compte (P5, R5).
 */
class AccountTwoFactorResetController extends Controller
{
    public function store(Request $request, User $account, ResetAccountTwoFactor $reset): RedirectResponse
    {
        Gate::authorize('resetTwoFactor', $account);

        $reset($account, $request->user());

        return redirect()->route('admin.accounts.show', $account)->with(
            'status',
            'Double authentification réinitialisée. Le mot de passe du compte a été invalidé, '
            .'ses sessions fermées, et un lien pour choisir un nouveau mot de passe lui a été envoyé.'
        );
    }
}
