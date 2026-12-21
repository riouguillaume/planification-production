<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Cache\RateLimiter;

/**
 * Limite des échecs de code TOTP par compte seul, quelle que soit l'adresse
 * IP (décision D3, critère 24) : 10 échecs en 15 minutes, puis blocage
 * temporaire.
 *
 * S'ajoute au limiteur « two-factor » (5 tentatives par minute pour un
 * couple compte + IP, C4). Seuls les échecs sont comptés. La fenêtre de
 * 15 minutes démarre au premier échec (fenêtre fixe du limiteur de Laravel).
 * Une connexion réussie ne remet pas le compteur à zéro.
 */
class TwoFactorAccountRateLimiter
{
    public const MAX_FAILURES = 10;

    public const DECAY_SECONDS = 900;

    public function __construct(private readonly RateLimiter $limiter) {}

    public function tooManyFailures(User $user): bool
    {
        return $this->limiter->tooManyAttempts($this->key($user), self::MAX_FAILURES);
    }

    public function recordFailure(User $user): void
    {
        $this->limiter->hit($this->key($user), self::DECAY_SECONDS);
    }

    public function availableIn(User $user): int
    {
        return $this->limiter->availableIn($this->key($user));
    }

    private function key(User $user): string
    {
        return 'two-factor-account|'.$user->getKey();
    }
}
