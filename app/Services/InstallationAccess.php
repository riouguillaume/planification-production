<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;

/**
 * Accès à la page d'installation (C1, R6, critère 14).
 *
 * La page n'existe (sinon « page introuvable ») que si un jeton d'au moins
 * 32 caractères est configuré et qu'aucun super administrateur n'existe,
 * quel que soit son état. Un jeton trop court, devinable, laisse la page
 * fermée. Le jeton soumis est comparé en temps constant ; les échecs sont
 * limités par adresse IP.
 */
class InstallationAccess
{
    public const MIN_TOKEN_LENGTH = 32;

    private const DECAY_SECONDS = 60;

    public function __construct(private readonly RateLimiter $limiter) {}

    public function isOpen(): bool
    {
        return strlen($this->configuredToken()) >= self::MIN_TOKEN_LENGTH
            && ! User::query()->where('role', Role::SuperAdmin)->exists();
    }

    /**
     * Vérifie le jeton soumis. Un échec est compté ; au-delà du seuil, même
     * un jeton exact est refusé jusqu'à la fin du délai.
     */
    public function acceptsToken(Request $request, mixed $token): bool
    {
        $key = 'installation|'.$request->ip();

        if ($this->limiter->tooManyAttempts($key, (int) config('installation.max_attempts_per_minute'))) {
            return false;
        }

        if (is_string($token) && hash_equals($this->configuredToken(), $token)) {
            return true;
        }

        $this->limiter->hit($key, self::DECAY_SECONDS);

        return false;
    }

    private function configuredToken(): string
    {
        return (string) config('installation.token');
    }
}
