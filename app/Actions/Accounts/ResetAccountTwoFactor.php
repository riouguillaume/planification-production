<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use App\Notifications\TwoFactorResetNotification;
use App\Services\AuditLogger;
use App\Services\DeferredNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

/**
 * Réinitialisation de la double authentification d'un compte (P5, R5) :
 * - secret, codes de secours et confirmation du TOTP effacés : le compte
 *   devra reconfigurer son TOTP à la connexion suivante ;
 * - mot de passe invalidé et lien de réinitialisation envoyé (R5) ;
 * - sessions fermées et jeton « Rester connecté » renouvelé.
 *
 * Deux origines :
 * - un administrateur dans l'application (__invoke) : règle des deux super
 *   administrateurs actifs sous verrou (M3, C7, Q1), droits (P12)
 *   contrôlés par UserPolicy::resetTwoFactor ;
 * - la commande serveur de dernier recours app:reset-two-factor
 *   (fromServer, P5 bis) : non soumise à la règle des deux (M3), mais
 *   impose elle aussi un nouveau mot de passe (M4).
 *
 * Journalisé : two_factor.reset et user.password_invalidated.
 */
class ResetAccountTwoFactor
{
    public function __construct(
        private readonly EnsureSuperAdminQuorum $ensureQuorum,
        private readonly CloseAccountSessions $closeSessions,
        private readonly DeferredNotifier $notifier,
        private readonly AuditLogger $logger,
    ) {}

    /**
     * Réinitialisation par un administrateur dans l'application.
     *
     * @throws AccountActionRefused compte désactivé ou non activé, ou super
     *                              administrateur dont la réinitialisation
     *                              laisserait moins de deux actifs (M3)
     */
    public function __invoke(User $target, User $actor): void
    {
        $this->reset($target, $actor, enforceQuorum: true, metadata: []);
    }

    /**
     * Dernier recours exécuté sur le serveur (P5 bis, commande
     * app:reset-two-factor), par exemple pour un super administrateur qui a
     * perdu son téléphone et ses codes de secours. Journalisé sans auteur.
     *
     * @throws AccountActionRefused compte désactivé ou non activé
     */
    public function fromServer(User $target): void
    {
        $this->reset($target, null, enforceQuorum: false, metadata: ['source' => 'console']);
    }

    /**
     * @param  array<string, string>  $metadata
     */
    private function reset(User $target, ?User $actor, bool $enforceQuorum, array $metadata): void
    {
        [$account, $token] = DB::transaction(function () use ($target, $actor, $enforceQuorum, $metadata): array {
            // Le TOTP effacé, le compte ne compte plus parmi les super
            // administrateurs actifs (Q1) : même contrôle, sous le même
            // verrou, qu'une désactivation (DeactivateAccount).
            if ($enforceQuorum) {
                ($this->ensureQuorum)($target, AccountActionRefused::superAdminQuorumForTwoFactorReset());
            }

            $account = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if (! $account->isActive()) {
                throw AccountActionRefused::accountDeactivated();
            }

            if (! $account->isActivated()) {
                throw AccountActionRefused::notActivated();
            }

            $account->forceFill([
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'two_factor_confirmed_at' => null,
                'password' => null,
            ])->save();

            $this->closeSessions->terminate($account);

            // Remplace tout lien de réinitialisation déjà émis.
            $token = Password::broker('users')->createToken($account);

            $this->logger->record(AuditEvent::TwoFactorReset, $actor, $account, $metadata);
            $this->logger->record(AuditEvent::PasswordInvalidated, $actor, $account, $metadata);

            return [$account, $token];
        }, attempts: 3);

        $this->notifier->send($account, new TwoFactorResetNotification($token));
    }
}
