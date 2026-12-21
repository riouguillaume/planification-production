<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laravel\Fortify\Fortify;

/**
 * Page d'enrôlement TOTP (P4) : lancement, QR code et confirmation par un
 * premier code, puis remise unique des codes de secours.
 *
 * Les actions elles-mêmes (activation, confirmation) sont les routes de
 * Fortify two-factor.enable et two-factor.confirm.
 */
class TwoFactorSetupController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasConfirmedTwoFactor()) {
            // Remise des codes de secours, juste après la confirmation seulement.
            if ($request->session()->get('status') === Fortify::TWO_FACTOR_AUTHENTICATION_CONFIRMED) {
                return view('auth.two-factor-setup', [
                    'step' => 'recovery-codes',
                    'recoveryCodes' => $user->recoveryCodes(),
                ]);
            }

            return redirect()->route('planning.index');
        }

        if ($user->two_factor_secret === null) {
            return view('auth.two-factor-setup', ['step' => 'start']);
        }

        return view('auth.two-factor-setup', [
            'step' => 'confirm',
            'qrCodeSvg' => $user->twoFactorQrCodeSvg(),
            'secretKey' => Fortify::currentEncrypter()->decrypt($user->two_factor_secret),
        ]);
    }
}
