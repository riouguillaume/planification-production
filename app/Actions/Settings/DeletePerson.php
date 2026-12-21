<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Suppression réelle d'une personne (E14 septies, A-16, QA15).
 *
 * Au lot A, les affectations n'existent pas : la suppression est toujours
 * possible (QA7). Le refus pour une personne affectée (G3, A-22) sera
 * ajouté ici au lot E. Nom et prénom restent dans le journal jusqu'à sa
 * purge à 12 mois (QA15).
 */
class DeletePerson
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(Person $person, User $actor): void
    {
        DB::transaction(function () use ($person, $actor): void {
            $current = Person::query()->lockForUpdate()->find($person->getKey())
                ?? throw new SettingsItemMissing('settings.people.index');

            $current->delete();

            $this->logger->record(AuditEvent::PersonDeleted, $actor, null, [
                'id' => $current->id,
                'label' => $current->fullName(),
            ]);
        });
    }
}
