<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

/**
 * Droits de gestion des comptes (P12, ADR 0007).
 *
 * | Action                                   | Super admin   | Admin               | Utilisateur |
 * |------------------------------------------|---------------|---------------------|-------------|
 * | Consulter les comptes                    | oui           | oui                 | non         |
 * | Créer un compte                          | tout rôle     | rôle utilisateur    | non         |
 * | Modifier, désactiver, réactiver, TOTP,   | tout compte   | comptes utilisateur | non         |
 * | renvoyer l'activation, fermer sessions   |               |                     |             |
 * | Changer un rôle (C6)                     | oui           | non                 | non         |
 *
 * - R3 : modifier nom, prénom, e-mail = mêmes droits que la désactivation.
 * - R4 : ni désactiver son propre compte, ni changer son propre rôle.
 * - R7 : fermer les sessions d'un compte = mêmes droits que la
 *   désactivation ; chacun ferme ses propres autres sessions par une route
 *   dédiée (closeOwnOtherSessions).
 * - Q8 : réactiver = mêmes droits que désactiver.
 *
 * Les règles d'état (compte déjà désactivé, anonymisé, deux super
 * administrateurs actifs...) sont appliquées par les actions métier, avec
 * un message explicite.
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $this->isAdministrator($actor);
    }

    public function view(User $actor, User $account): bool
    {
        return $this->isAdministrator($actor);
    }

    /**
     * Sans rôle précisé : le compte connecté peut-il créer au moins un compte ?
     */
    public function create(User $actor, ?Role $role = null): bool
    {
        if ($role === null) {
            return $this->creatableRoles($actor) !== [];
        }

        return in_array($role, $this->creatableRoles($actor), true);
    }

    public function update(User $actor, User $account): bool
    {
        return $this->manages($actor, $account);
    }

    public function deactivate(User $actor, User $account): bool
    {
        return $this->manages($actor, $account) && ! $actor->is($account);
    }

    public function reactivate(User $actor, User $account): bool
    {
        return $this->deactivate($actor, $account);
    }

    /**
     * Suppression ou anonymisation immédiate (P9 révisée, ADR 0015).
     */
    public function remove(User $actor, User $account): bool
    {
        return $actor->isSuperAdmin() && ! $actor->is($account);
    }

    public function changeRole(User $actor, User $account): bool
    {
        return $actor->isSuperAdmin() && ! $actor->is($account);
    }

    public function resetTwoFactor(User $actor, User $account): bool
    {
        return $this->manages($actor, $account);
    }

    public function resendActivation(User $actor, User $account): bool
    {
        return $this->manages($actor, $account);
    }

    public function closeSessions(User $actor, User $account): bool
    {
        return $this->manages($actor, $account);
    }

    /**
     * R7 : tout compte connecté peut fermer ses propres autres sessions.
     */
    public function closeOwnOtherSessions(User $actor): bool
    {
        return true;
    }

    /**
     * Rôles que le compte connecté peut attribuer à la création (P12).
     *
     * @return list<Role>
     */
    public function creatableRoles(User $actor): array
    {
        return match ($actor->role) {
            Role::SuperAdmin => Role::cases(),
            Role::Admin => [Role::User],
            default => [],
        };
    }

    /**
     * Hiérarchie de P12 : le super administrateur gère tous les comptes,
     * l'administrateur seulement les comptes de rôle utilisateur.
     */
    private function manages(User $actor, User $account): bool
    {
        return match ($actor->role) {
            Role::SuperAdmin => true,
            Role::Admin => $account->role === Role::User,
            default => false,
        };
    }

    private function isAdministrator(User $actor): bool
    {
        return in_array($actor->role, [Role::SuperAdmin, Role::Admin], true);
    }
}
