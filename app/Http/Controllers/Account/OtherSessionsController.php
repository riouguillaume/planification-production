<?php

namespace App\Http\Controllers\Account;

use App\Actions\Accounts\CloseAccountSessions;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Fermeture de ses propres autres sessions (R7). La session en cours est
 * conservée, sous un nouvel identifiant (S3 : un cookie déjà copié ne vaut
 * plus rien) ; le jeton « Rester connecté » est renouvelé pour tous les
 * appareils du compte (Q7).
 */
class OtherSessionsController extends Controller
{
    public function destroy(Request $request, CloseAccountSessions $closeSessions): RedirectResponse
    {
        Gate::authorize('closeOwnOtherSessions', User::class);

        $closeSessions($request->user(), $request->user(), $request->session()->getId());
        $request->session()->regenerate(destroy: true);

        return redirect()->route('account.security')->with('status', 'Vos autres sessions ont été fermées.');
    }
}
