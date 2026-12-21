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
 * Réinitialisation de la double authentification d'un compte par un
 * administrateur (P5, R5) :
 * - secret, codes de secours et confirmation du TOTP effacés : le compte
 *   devra reconfigurer son TOTP à la connexion suivante ;
 * - mot de passe invalidé et lien de réinitialisation envoyé (R5) ;
 * - sessions fermées et jeton « Rester connecté » renouvelé.
 *
 * Journalisé : two_factor.reset et user.password_invalidated.
 * Les droits (P12) sont contrôlés par UserPolicy::resetTwoFactor.
 */
class ResetAccountTwoFactor
{
    public function __construct(
        private readonly CloseAccountSessions $closeSessions,
        private readonly DeferredNotifier $notifier,
        private readonly AuditLogger $logger,
    ) {}

    public function __invoke(User $target, User $actor): void
    {
        [$account, $token] = DB::transaction(function () use ($target, $actor): array {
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

            $this->logger->record(AuditEvent::TwoFactorReset, $actor, $account);
            $this->logger->record(AuditEvent::PasswordInvalidated, $actor, $account);

            return [$account, $token];
        });

        $this->notifier->send($account, new TwoFactorResetNotification($token));
    }
}
