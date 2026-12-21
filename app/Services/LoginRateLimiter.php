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

    /**
     * Clé du limiteur qui bloque la requête (couple e-mail + IP en priorité,
     * sinon IP seule) et durée restante du blocage, pour ne journaliser
     * qu'une fois chaque blocage.
     *
     * @return array{0: string, 1: int}
     */
    public function lockout(Request $request): array
    {
        $key = parent::tooManyAttempts($request) ? $this->throttleKey($request) : $this->ipKey($request);

        return [$key, $this->limiter->availableIn($key)];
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
