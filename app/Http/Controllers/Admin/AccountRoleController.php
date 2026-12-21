<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Accounts\ChangeAccountRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ChangeAccountRoleRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/**
 * Changement de rôle (C6, critère 19), réservé au super administrateur.
 */
class AccountRoleController extends Controller
{
    public function update(ChangeAccountRoleRequest $request, User $account, ChangeAccountRole $changeRole): RedirectResponse
    {
        Gate::authorize('changeRole', $account);

        $changeRole($account, $request->role(), $request->user());

        return redirect()->route('admin.accounts.show', $account)->with('status', 'Rôle modifié.');
    }
}
