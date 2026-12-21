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
 * sont refusées par précaution (voir mayHoldSecret()) ; un champ métier
 * nommé « code » reste journalisable.
 */
class AuditLogger
{
    public const USER_AGENT_MAX_LENGTH = 255;

    /**
     * Fragments refusés n'importe où dans une clé de métadonnées (clé
     * ramenée en minuscules, sans séparateur : « twoFactorSecret » et
     * « two_factor_secret » deviennent « twofactorsecret »).
     */
    private const FORBIDDEN_KEY_FRAGMENTS = ['password', 'passwd', 'token', 'secret', 'recovery', 'totp'];

    /**
     * Clés refusées telles quelles (même normalisation) : code à usage unique
     * ou code de double authentification nommé sans le mot « code ».
     */
    private const FORBIDDEN_KEYS = ['otp', 'pin', 'pincode', 'mfa', '2fa'];

    /**
     * Une clé contenant « code » est refusée si elle contient aussi l'un de
     * ces fragments : code TOTP, de secours ou à usage unique. Un champ
     * métier nommé « code » (ou « operation_code ») reste accepté.
     */
    private const SECRET_CODE_QUALIFIERS = [
        'twofactor', '2fa', 'mfa', 'otpcode', 'authcode', 'authentication', 'authorization',
        'backup', 'verification', 'security', 'onetime', 'login', 'confirm',
    ];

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
            if ($this->mayHoldSecret((string) $key)) {
                throw new InvalidArgumentException("Clé de métadonnées interdite dans le journal d'audit : {$key}.");
            }
        }
    }

    private function mayHoldSecret(string $key): bool
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', Str::lower($key));

        if (in_array($normalized, self::FORBIDDEN_KEYS, true)
            || Str::contains($normalized, self::FORBIDDEN_KEY_FRAGMENTS)) {
            return true;
        }

        return str_contains($normalized, 'code')
            && Str::contains($normalized, self::SECRET_CODE_QUALIFIERS);
    }
}
