<?php

namespace App\Listeners;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LoginRateLimiter;
use App\Services\TwoFactorAccountRateLimiter;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Laravel\Fortify\Events\PasswordUpdatedViaController;
use Laravel\Fortify\Events\RecoveryCodeReplaced;
use Laravel\Fortify\Events\RecoveryCodesGenerated;
use Laravel\Fortify\Events\TwoFactorAuthenticationConfirmed;
use Laravel\Fortify\Events\TwoFactorAuthenticationFailed;
use Laravel\Fortify\Fortify;

/**
 * Journalise les événements d'authentification (P10, Q4, R8, R9, critère 8).
 * Compte aussi chaque code TOTP refusé pour la limite par compte seul (D3,
 * critère 24), à partir du même événement.
 *
 * Abonné déclaré dans AppServiceProvider. Les méthodes ne commencent pas
 * par « handle » pour ne pas être enregistrées une seconde fois par la
 * découverte automatique des écouteurs.
 *
 * Conventions :
 * - actor = le compte qui a agi ; nul quand l'auteur n'est pas prouvé
 *   (échec de connexion, blocage) ;
 * - target = le compte concerné ; nul pour une adresse inconnue, qui n'est
 *   jamais enregistrée (Q5) ;
 * - aucun secret : les identifiants contenus dans l'événement Failed et le
 *   code de RecoveryCodeReplaced ne sont jamais lus.
 */
class RecordAuthenticationEvents
{
    public function __construct(
        private readonly AuditLogger $logger,
        private readonly LoginRateLimiter $loginLimiter,
        private readonly TwoFactorAccountRateLimiter $twoFactorLimiter,
    ) {}

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $events): array
    {
        return [
            Login::class => 'onLogin',
            Failed::class => 'onFailed',
            Lockout::class => 'onLockout',
            TwoFactorAuthenticationFailed::class => 'onTwoFactorFailed',
            TwoFactorAuthenticationConfirmed::class => 'onTwoFactorConfirmed',
            RecoveryCodeReplaced::class => 'onRecoveryCodeUsed',
            RecoveryCodesGenerated::class => 'onRecoveryCodesRegenerated',
            PasswordReset::class => 'onPasswordReset',
            PasswordUpdatedViaController::class => 'onPasswordChanged',
        ];
    }

    /**
     * Connexion réussie, après l'étape TOTP, ou reconnexion par le cookie
     * « Rester connecté » (R9 : metadata.remembered = true, session prolongée).
     */
    public function onLogin(Login $event): void
    {
        if (! $event->user instanceof User) {
            return;
        }

        $remembered = Auth::guard($event->guard)->viaRemember();

        // Cookie « Rester connecté » d'un compte qui ne peut plus se
        // connecter : la session est aussitôt fermée par EnsureAccountIsActive.
        if (! $event->user->canAuthenticate()) {
            $this->logger->record(AuditEvent::LoginFailed, null, $event->user, ['reason' => 'inactive_account']);

            return;
        }

        $this->logger->record(
            AuditEvent::LoginSucceeded,
            $event->user,
            $event->user,
            $remembered ? ['remembered' => true] : [],
        );
    }

    /**
     * Échec sur le mot de passe. Seul l'identifiant du compte est conservé,
     * s'il existe ; ni l'adresse saisie (Q5) ni le mot de passe.
     */
    public function onFailed(Failed $event): void
    {
        $target = $event->user instanceof User
            ? $event->user
            : $this->accountFor($event->credentials[Fortify::username()] ?? null);

        $this->logger->record(AuditEvent::LoginFailed, null, $target, ['reason' => 'password']);
    }

    /**
     * Blocage temporaire sur le formulaire de connexion (C4, R2). Fortify
     * émet cet événement à chaque requête refusée : une seule entrée est
     * écrite par limiteur et par fenêtre de blocage (A1).
     * Le blocage sur le code TOTP est journalisé par le limiteur
     * « two-factor » (FortifyServiceProvider), qui n'émet pas cet événement.
     */
    public function onLockout(Lockout $event): void
    {
        [$key, $seconds] = $this->loginLimiter->lockout($event->request);

        $this->logger->recordLockout(
            'login|'.$key,
            $seconds,
            $this->accountFor($event->request->input(Fortify::username())),
            'password',
        );
    }

    /**
     * Code TOTP ou code de secours refusé : journalisé, et compté pour la
     * limite par compte seul (D3), vérifiée par
     * App\Http\Controllers\Auth\TwoFactorAuthenticatedSessionController.
     */
    public function onTwoFactorFailed(TwoFactorAuthenticationFailed $event): void
    {
        $user = $this->user($event->user);

        if ($user !== null) {
            $this->twoFactorLimiter->recordFailure($user);
        }

        $this->logger->record(AuditEvent::LoginFailed, null, $user, ['reason' => 'two_factor']);
    }

    public function onTwoFactorConfirmed(TwoFactorAuthenticationConfirmed $event): void
    {
        $user = $this->user($event->user);

        $this->logger->record(AuditEvent::TwoFactorEnabled, $user, $user);
    }

    /**
     * Code de secours accepté à la connexion (Q4). Le code n'est pas lu.
     */
    public function onRecoveryCodeUsed(RecoveryCodeReplaced $event): void
    {
        $user = $this->user($event->user);

        $this->logger->record(AuditEvent::RecoveryCodeUsed, $user, $user);
    }

    /**
     * Régénération de ses codes de secours par l'utilisateur (R8).
     */
    public function onRecoveryCodesRegenerated(RecoveryCodesGenerated $event): void
    {
        $user = $this->user($event->user);

        $this->logger->record(AuditEvent::RecoveryCodesRegenerated, $user, $user);
    }

    /**
     * Réinitialisation par le lien « mot de passe oublié » (Q4).
     */
    public function onPasswordReset(PasswordReset $event): void
    {
        $user = $this->user($event->user);

        $this->logger->record(AuditEvent::PasswordReset, $user, $user);
    }

    /**
     * Changement de son propre mot de passe (R8).
     */
    public function onPasswordChanged(PasswordUpdatedViaController $event): void
    {
        $user = $this->user($event->user);

        $this->logger->record(AuditEvent::PasswordChanged, $user, $user);
    }

    private function accountFor(mixed $email): ?User
    {
        if (! is_string($email) || $email === '') {
            return null;
        }

        return User::query()->where('email', Str::lower($email))->first();
    }

    private function user(mixed $user): ?User
    {
        return $user instanceof User ? $user : null;
    }
}
