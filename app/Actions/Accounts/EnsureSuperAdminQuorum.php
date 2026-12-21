<?php

namespace App\Actions\Accounts;

use App\Enums\Role;
use App\Exceptions\AccountActionRefused;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Règle des deux super administrateurs actifs (C7, critère 20, Q1).
 *
 * À appeler dans une transaction, avant de désactiver ou de rétrograder un
 * compte : les lignes des super administrateurs non désactivés sont
 * verrouillées (SELECT ... FOR UPDATE) jusqu'à la fin de la transaction.
 * Une seconde opération simultanée attend le verrou, relit l'état à jour
 * et est refusée si la règle n'est plus respectée (docs/DATABASE.md,
 * « Concurrence »).
 */
class EnsureSuperAdminQuorum
{
    public const MINIMUM_ACTIVE_SUPER_ADMINS = 2;

    /**
     * @throws AccountActionRefused si retirer ce compte laisserait moins de
     *                              deux super administrateurs actifs
     */
    public function __invoke(User $target): void
    {
        if (DB::transactionLevel() === 0) {
            throw new LogicException('La règle des deux super administrateurs doit être contrôlée dans une transaction.');
        }

        $active = User::query()
            ->where('role', Role::SuperAdmin)
            ->whereNull('deactivated_at')
            ->lockForUpdate()
            ->get()
            ->filter(fn (User $user) => $user->isActiveSuperAdmin());

        if (! $active->contains('id', $target->getKey())) {
            return;
        }

        if ($active->count() - 1 < self::MINIMUM_ACTIVE_SUPER_ADMINS) {
            throw AccountActionRefused::superAdminQuorum();
        }
    }
}
