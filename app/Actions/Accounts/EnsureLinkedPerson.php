<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;

/**
 * Ressource humaine liée à un compte (ADR 0014) : créée avec le nom du
 * compte si elle n'existe pas encore, journalisée par son numéro (QA15).
 * Rien pour un super administrateur ni pour un compte anonymisé.
 *
 * L'état « inactive » n'est pas enregistré : il se déduit du compte
 * (Person::isActive). À appeler dans la transaction qui a verrouillé ou créé
 * le compte ; la personne est relue sous verrou, face à sa suppression
 * concurrente (DeletePerson). Pas pour un compte qui vient d'être créé : ce
 * verrou, posé sur une absence, ferait s'interbloquer deux créations.
 */
class EnsureLinkedPerson
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(User $account, User $actor): void
    {
        if ($account->isSuperAdmin() || $account->isAnonymized()) {
            return;
        }

        if (! $account->wasRecentlyCreated && $account->person()->lockForUpdate()->first() !== null) {
            return;
        }

        $person = new Person(['last_name' => $account->last_name, 'first_name' => $account->first_name]);
        $person->forceFill(['user_id' => $account->getKey()])->save();

        $this->logger->record(AuditEvent::PersonCreated, $actor, null, [
            'id' => $person->id,
            'label' => $person->auditLabel(),
        ]);
    }
}
