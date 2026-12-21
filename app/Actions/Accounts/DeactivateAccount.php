<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Désactive un compte (P9, critère 6) : le compte ne peut plus se
 * connecter, ses sessions sont fermées, son jeton « Rester connecté » est
 * renouvelé et ses liens en cours (activation, réinitialisation) sont
 * supprimés. Règle des deux super administrateurs (C7) sous verrou.
 *
 * Les droits (P12) et l'interdiction de se désactiver soi-même (R4) sont
 * contrôlés par UserPolicy::deactivate.
 */
class DeactivateAccount
{
    public function __construct(
        private readonly EnsureSuperAdminQuorum $ensureQuorum,
        private readonly CloseAccountSessions $closeSessions,
        private readonly AuditLogger $logger,
    ) {}

    public function __invoke(User $target, User $actor): void
    {
        DB::transaction(function () use ($target, $actor): void {
            ($this->ensureQuorum)($target);

            $account = User::query()->lockForUpdate()->findOrFail($target->getKey());

            if (! $account->isActive()) {
                throw AccountActionRefused::alreadyDeactivated();
            }

            $account->forceFill([
                'deactivated_at' => now(),
                'deactivated_by' => $actor->getKey(),
            ])->save();

            foreach (config('auth.passwords') as $broker) {
                DB::table($broker['table'])->where('email', $account->email)->delete();
            }

            $this->closeSessions->terminate($account);

            $this->logger->record(AuditEvent::UserDeactivated, $actor, $account);
        }, attempts: 3);
    }
}
