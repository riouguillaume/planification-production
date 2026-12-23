<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use App\Notifications\ActivateAccountNotification;
use App\Services\AuditLogger;
use App\Services\DeferredNotifier;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\DB;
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
        $this->notifier->send($account, new ActivateAccountNotification($this->createToken($account)));
    }

    /**
     * Contrôle le compte et crée son jeton, sans rien envoyer.
     */
    private function createToken(User $account): string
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

        return $broker->createToken($account);
    }

    /**
     * Renvoi par un administrateur (C2), journalisé (Q4). Le compte est relu
     * sous verrou : une suppression simultanée (ADR 0015) ne laisse pas de
     * jeton à son ancienne adresse. L'e-mail n'est prévu qu'une fois la
     * transaction validée : annulée ou rejouée, elle n'envoie rien.
     */
    public function resend(User $account, User $actor): void
    {
        [$current, $token] = DB::transaction(function () use ($account, $actor): array {
            $current = User::query()->lockForUpdate()->find($account->getKey())
                ?? throw AccountActionRefused::missing();

            $token = $this->createToken($current);

            $this->logger->record(AuditEvent::ActivationLinkResent, $actor, $current);

            return [$current, $token];
        }, attempts: 3);

        $this->notifier->send($current, new ActivateAccountNotification($token));
    }
}
