<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Change le rôle d'un compte (C6, critère 19), journalisé avec l'ancien et
 * le nouveau rôle. Une rétrogradation qui laisserait moins de deux super
 * administrateurs actifs est refusée (C7, critère 20).
 *
 * Réservé au super administrateur, jamais sur son propre compte (R4) :
 * contrôlé par UserPolicy::changeRole.
 */
class ChangeAccountRole
{
    public function __construct(
        private readonly EnsureSuperAdminQuorum $ensureQuorum,
        private readonly EnsureLinkedPerson $ensurePerson,
        private readonly AuditLogger $logger,
    ) {}

    public function __invoke(User $target, Role $role, User $actor): void
    {
        DB::transaction(function () use ($target, $role, $actor): void {
            if ($role !== Role::SuperAdmin) {
                ($this->ensureQuorum)($target);
            }

            $account = User::query()->lockForUpdate()->findOrFail($target->getKey());
            $previous = $account->role;

            if ($previous === $role) {
                throw AccountActionRefused::sameRole();
            }

            $account->forceFill(['role' => $role])->save();

            $this->logger->record(AuditEvent::UserRoleChanged, $actor, $account, [
                'from' => $previous->value,
                'to' => $role->value,
            ]);

            // Rétrogradation d'un compte qui n'a jamais eu de personne liée.
            ($this->ensurePerson)($account, $actor);
        }, attempts: 3);
    }
}
