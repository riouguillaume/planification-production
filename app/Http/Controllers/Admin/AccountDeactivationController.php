<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Accounts\DeactivateAccount;
use App\Actions\Accounts\ReactivateAccount;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Désactivation (P9, critère 6) et réactivation (Q8, D1) d'un compte.
 */
class AccountDeactivationController extends Controller
{
    public function store(Request $request, User $account, DeactivateAccount $deactivate): RedirectResponse
    {
        Gate::authorize('deactivate', $account);

        $deactivate($account, $request->user());

        return redirect()->route('admin.accounts.show', $account)
            ->with('status', 'Compte désactivé. Ses sessions ont été fermées.');
    }

    public function destroy(Request $request, User $account, ReactivateAccount $reactivate): RedirectResponse
    {
        Gate::authorize('reactivate', $account);

        $reactivate($account, $request->user());

        return redirect()->route('admin.accounts.show', $account)->with('status', 'Compte réactivé.');
    }
}
