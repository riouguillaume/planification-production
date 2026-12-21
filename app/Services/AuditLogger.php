<?php

namespace App\Services;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Écriture du journal d'audit (P10, C8, critère 8). Écriture synchrone.
 *
 * L'adresse IP et le navigateur sont lus dans la requête en cours ; le
 * navigateur est tronqué à la taille de la colonne.
 *
 * Interdit dans le journal : mot de passe (même erroné), jeton, secret ou
 * code TOTP, code de secours, remember_token, et l'adresse saisie pour un
 * compte inconnu (Q5). Les clés de métadonnées qui pourraient en contenir
 * sont refusées par précaution.
 */
class AuditLogger
{
    public const USER_AGENT_MAX_LENGTH = 255;

    /**
     * Fragments de clés refusés dans les métadonnées.
     */
    private const FORBIDDEN_METADATA_KEYS = ['password', 'token', 'secret', 'code'];

    /**
     * @param  array<string, scalar|null>  $metadata  détails sans secret
     */
    public function record(AuditEvent $event, ?User $actor = null, ?User $target = null, array $metadata = []): AuditLog
    {
        $this->assertNoSecret($metadata);

        $request = app(Request::class);
        $userAgent = $request->userAgent();

        return AuditLog::create([
            'event' => $event,
            'actor_id' => $actor?->getKey(),
            'target_user_id' => $target?->getKey(),
            'ip_address' => $request->ip(),
            'user_agent' => $userAgent === null ? null : Str::substr($userAgent, 0, self::USER_AGENT_MAX_LENGTH),
            'metadata' => $metadata === [] ? null : $metadata,
        ]);
    }

    /**
     * Blocage temporaire (C4, R2, D3) : une seule entrée par clé de limiteur
     * et par fenêtre de blocage. Les limiteurs signalent le blocage à chaque
     * requête refusée ; sans ce filtre, une attaque remplirait le journal (A1).
     *
     * @param  string  $limiterKey  clé du limiteur qui bloque (hachée avant usage)
     * @param  int  $seconds  durée restante du blocage
     */
    public function recordLockout(string $limiterKey, int $seconds, ?User $target, string $reason): void
    {
        if (Cache::add('audit-lockout|'.hash('sha256', $limiterKey), true, max(1, $seconds))) {
            $this->record(AuditEvent::Lockout, null, $target, ['reason' => $reason]);
        }
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function assertNoSecret(array $metadata): void
    {
        foreach (array_keys($metadata) as $key) {
            foreach (self::FORBIDDEN_METADATA_KEYS as $forbidden) {
                if (str_contains(Str::lower((string) $key), $forbidden)) {
                    throw new InvalidArgumentException("Clé de métadonnées interdite dans le journal d'audit : {$key}.");
                }
            }
        }
    }
}
