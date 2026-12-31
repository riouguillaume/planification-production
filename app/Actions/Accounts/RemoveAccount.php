<?php

namespace App\Actions\Accounts;

use App\Enums\AccountRemovalMode;
use App\Enums\AuditEvent;
use App\Exceptions\AccountActionRefused;
use App\Models\AuditLog;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

/**
 * Suppression d'un compte par un super administrateur (P9 révisée, ADR 0015).
 *
 * - Compte jamais activé, auteur d'aucune action et dont la personne liée n'a
 *   ni opération ni entrée RH (LK7) : la ligne est supprimée. Ses entrées du journal sont
 *   conservées et désignent « Compte n° X ».
 * - Tout autre compte : anonymisation immédiate et définitive. Le compte est
 *   désactivé, la ligne et l'historique restent.
 *
 * Dans les deux cas, la personne liée absente du planning est supprimée ; avec
 * des opérations ou des entrées RH, elle est conservée, inactive et sans nom.
 * Aucune opération n'est modifiée ; ses entrées RH sont supprimées par
 * AnonymizeAccount (HR-9).
 *
 * Les droits et l'interdiction de supprimer son propre compte sont contrôlés
 * par UserPolicy::remove. La règle des deux super administrateurs (C7, M3) et
 * le mode affiché à la confirmation sont revérifiés ici sous verrou, comme
 * les droits de l'auteur : le
 * compte, puis sa personne, avant toute lecture ordinaire, pour qu'une
 * activation ou une affectation simultanée soit attendue puis vue.
 */
class RemoveAccount
{
    public function __construct(
        private readonly EnsureSuperAdminQuorum $ensureQuorum,
        private readonly CloseAccountSessions $closeSessions,
        private readonly DeleteAccountTokens $deleteTokens,
        private readonly AnonymizeAccount $anonymize,
        private readonly AuditLogger $logger,
    ) {}

    /**
     * @param  AccountRemovalMode  $confirmed  mode annoncé sur la page de confirmation
     */
    public function __invoke(User $target, AccountRemovalMode $confirmed, User $actor): void
    {
        DB::transaction(function () use ($target, $confirmed, $actor): void {
            ($this->ensureQuorum)($target);
            $this->ensureActorStillAllowed($actor);

            $account = User::query()->lockForUpdate()->find($target->getKey())
                ?? throw AccountActionRefused::missing();

            if ($account->isAnonymized()) {
                throw AccountActionRefused::alreadyAnonymized();
            }

            $person = $account->person()->lockForUpdate()->first();

            if (self::modeFor($account) !== $confirmed) {
                throw AccountActionRefused::removalOutdated();
            }

            $this->closeSessions->terminate($account);

            if ($person !== null && ! $person->isPlanned()) {
                $this->deletePerson($person, $actor);
            }

            match ($confirmed) {
                AccountRemovalMode::Delete => $this->delete($account, $actor),
                AccountRemovalMode::Anonymize => $this->anonymizeNow($account, $actor),
            };
        }, attempts: 3);
    }

    /**
     * « Sans historique » : jamais activé et auteur d'aucune action. Une
     * personne qui figure au planning impose l'anonymisation : sans la ligne de
     * son compte, elle ne serait plus inactive (ADR 0014).
     */
    public static function modeFor(User $account): AccountRemovalMode
    {
        $hasHistory = $account->isActivated()
            || AuditLog::query()->where('actor_id', $account->getKey())->exists()
            || User::query()->where('deactivated_by', $account->getKey())->exists()
            || $account->person?->isPlanned() === true;

        return $hasHistory ? AccountRemovalMode::Anonymize : AccountRemovalMode::Delete;
    }

    /**
     * Auteur désactivé, rétrogradé ou supprimé pendant l'attente du verrou :
     * l'action étant irréversible, ses droits sont relus.
     */
    private function ensureActorStillAllowed(User $actor): void
    {
        if (User::query()->lockForUpdate()->find($actor->getKey())?->isActiveSuperAdmin() !== true) {
            throw new AuthorizationException;
        }
    }

    private function delete(User $account, User $actor): void
    {
        ($this->deleteTokens)($account->email);

        AuditLog::detachAccount($account);
        $account->delete();

        $this->logger->record(AuditEvent::UserDeleted, $actor, null, [
            'id' => $account->id,
            'label' => $account->auditLabel(),
            'role' => $account->role->value,
        ]);
    }

    private function anonymizeNow(User $account, User $actor): void
    {
        if ($account->isActive()) {
            $account->forceFill(['deactivated_at' => now(), 'deactivated_by' => $actor->getKey()]);
        }

        ($this->anonymize)($account);

        $this->logger->record(AuditEvent::UserAnonymized, $actor, $account, ['id' => $account->id]);
    }

    private function deletePerson(Person $person, User $actor): void
    {
        $person->delete();

        $this->logger->record(AuditEvent::PersonDeleted, $actor, null, [
            'id' => $person->id,
            'label' => $person->auditLabel(),
        ]);
    }
}
