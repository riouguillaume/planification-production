<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\LinkedPersonProtected;
use App\Exceptions\SettingsItemMissing;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Modification du nom et du prénom d'une personne (E11, A-15).
 *
 * Le dernier enregistrement l'emporte (A8, G8). La relecture sous verrou
 * rend exacte la liste des champs modifiés, seule journalisée (ni nom ni
 * prénom, anciens ou nouveaux : QA15) ; une personne supprimée
 * entre-temps est signalée (QA9). Un enregistrement sans changement n'est
 * pas journalisé (réponse O3). Le nom d'une personne liée vient de son
 * compte : refus (ADR 0014).
 */
class UpdatePerson
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  array{last_name: string, first_name: string}  $data
     */
    public function __invoke(Person $person, array $data, User $actor): Person
    {
        return DB::transaction(function () use ($person, $data, $actor): Person {
            $current = Person::query()->lockForUpdate()->find($person->getKey())
                ?? throw new SettingsItemMissing('settings.people.index');

            if ($current->isLinked()) {
                throw LinkedPersonProtected::rename();
            }

            $current->fill(['last_name' => $data['last_name'], 'first_name' => $data['first_name']]);

            if (! $current->isDirty()) {
                return $current;
            }

            $fields = implode(',', array_keys($current->getDirty()));
            $current->save();

            $this->logger->record(AuditEvent::PersonUpdated, $actor, null, [
                'id' => $current->id,
                'label' => $current->auditLabel(),
                'fields' => $fields,
            ]);

            return $current;
        });
    }
}
