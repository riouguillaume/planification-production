<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Accounts\SendActivationLink;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Renvoi du lien d'activation (C2, critère 15) : invalide le précédent.
 */
class AccountActivationLinkController extends Controller
{
    public function store(Request $request, User $account, SendActivationLink $sendActivationLink): RedirectResponse
    {
        Gate::authorize('resendActivation', $account);

        $sendActivationLink->resend($account, $request->user());

        return redirect()->route('admin.accounts.show', $account)
            ->with('status', "Un nouveau lien d'activation a été envoyé ; le précédent n'est plus valable.");
    }
}
