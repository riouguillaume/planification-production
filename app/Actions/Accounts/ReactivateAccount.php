<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Réactive un compte désactivé (Q8), journalisé. Un compte anonymisé ne
 * peut pas être réactivé (D1) : il faut créer un nouveau compte.
 *
 * Les droits sont ceux de la désactivation (UserPolicy::reactivate).
 */
class ReactivateAccount
{
    public function __construct(
        private readonly EnsureLinkedPerson $ensurePerson,
        private readonly AuditLogger $logger,
    ) {}

    public function __invoke(User $target, User $actor): void
    {
        DB::transaction(function () use ($target, $actor): void {
            $account = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if ($account->isAnonymized()) {
                throw AccountActionRefused::anonymized();
            }

            if ($account->isActive()) {
                throw AccountActionRefused::notDeactivated();
            }

            $account->forceFill([
                'deactivated_at' => null,
                'deactivated_by' => null,
            ])->save();

            $this->logger->record(AuditEvent::UserReactivated, $actor, $account);

            // Personne supprimée du paramétrage pendant la désactivation.
            ($this->ensurePerson)($account, $actor);
        }, attempts: 3);
    }
}
