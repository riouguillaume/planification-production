<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Fortify\Fortify;

/**
 * Page « Sécurité du compte » (R7, R8) : changement de son mot de passe
 * (mot de passe actuel exigé par UpdateUserPassword), régénération des
 * codes de secours (confirmation du mot de passe exigée par Fortify) et
 * fermeture de ses autres sessions. Les actions sont les routes de Fortify
 * et OtherSessionsController.
 */
class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.security', [
            // Nouveaux codes de secours : affichés une seule fois, juste après leur régénération.
            'recoveryCodes' => $request->session()->get('status') === Fortify::RECOVERY_CODES_GENERATED
                ? $request->user()->recoveryCodes()
                : null,
        ]);
    }
}
