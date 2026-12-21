<?php

namespace App\Services;

use Illuminate\Http\Request;
use Laravel\Fortify\LoginRateLimiter as FortifyLoginRateLimiter;

/**
 * Limiteur des échecs de connexion par mot de passe.
 *
 * - Limite native de Fortify : 5 échecs par minute pour un même couple
 *   e-mail (ou compte) + adresse IP (C4, critère 17).
 * - Limite ajoutée : 20 échecs par minute pour une même adresse IP, tous
 *   comptes confondus (A1, R2).
 *
 * Seuls les échecs sont comptés. Une connexion réussie remet à zéro le
 * compteur du couple e-mail + IP, pas celui de l'adresse IP, pour qu'un
 * attaquant ne puisse pas le réinitialiser avec son propre compte.
 */
class LoginRateLimiter extends FortifyLoginRateLimiter
{
    public const MAX_FAILURES_PER_IP = 20;

    private const DECAY_SECONDS = 60;

    public function tooManyAttempts(Request $request)
    {
        return parent::tooManyAttempts($request) || $this->ipIsLocked($request);
    }

    public function increment(Request $request)
    {
        parent::increment($request);

        $this->limiter->hit($this->ipKey($request), self::DECAY_SECONDS);
    }

    public function availableIn(Request $request)
    {
        $seconds = parent::availableIn($request);

        if ($this->ipIsLocked($request)) {
            $seconds = max($seconds, $this->limiter->availableIn($this->ipKey($request)));
        }

        return $seconds;
    }

    private function ipIsLocked(Request $request): bool
    {
        return $this->limiter->tooManyAttempts($this->ipKey($request), self::MAX_FAILURES_PER_IP);
    }

    private function ipKey(Request $request): string
    {
        return 'login-ip|'.$request->ip();
    }
}
