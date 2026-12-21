<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Accounts\CloseAccountSessions;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Fermeture à distance des sessions d'un compte (P7 bis, R7).
 */
class AccountSessionsController extends Controller
{
    public function destroy(Request $request, User $account, CloseAccountSessions $closeSessions): RedirectResponse
    {
        Gate::authorize('closeSessions', $account);

        // Ses propres sessions (super administrateur) : la session en cours est conservée.
        $keep = $request->user()->is($account) ? $request->session()->getId() : null;

        $closeSessions($account, $request->user(), $keep);

        return redirect()->route('admin.accounts.show', $account)->with('status', 'Sessions fermées.');
    }
}
