<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use App\Notifications\ActivateAccountNotification;
use App\Services\AuditLogger;
use App\Services\DeferredNotifier;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;

/**
 * Lien d'activation d'un compte (P2, C2, critère 15), par le broker
 * « activations » : jeton haché en base, 72 heures, usage unique. Un nouvel
 * envoi supprime le jeton précédent, donc invalide l'ancien lien.
 *
 * L'e-mail part après la réponse HTTP (ADR 0006).
 */
class SendActivationLink
{
    public const BROKER = 'activations';

    public function __construct(
        private readonly DeferredNotifier $notifier,
        private readonly AuditLogger $logger,
    ) {}

    /**
     * Premier envoi, à la création du compte (journalisée par CreateAccount).
     */
    public function __invoke(User $account): void
    {
        if ($account->isActivated()) {
            throw AccountActionRefused::alreadyActivated();
        }

        if (! $account->isActive()) {
            throw AccountActionRefused::accountDeactivated();
        }

        /** @var PasswordBroker $broker */
        $broker = Password::broker(self::BROKER);

        // Délai anti-rafale du broker (60 secondes) : évite un double envoi.
        if ($broker->getRepository()->recentlyCreatedToken($account)) {
            throw AccountActionRefused::activationLinkThrottled();
        }

        $token = $broker->createToken($account);

        $this->notifier->send($account, new ActivateAccountNotification($token));
    }

    /**
     * Renvoi par un administrateur (C2), journalisé (Q4).
     */
    public function resend(User $account, User $actor): void
    {
        $this($account);

        $this->logger->record(AuditEvent::ActivationLinkResent, $actor, $account);
    }
}
