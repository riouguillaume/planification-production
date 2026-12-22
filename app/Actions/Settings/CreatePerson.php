<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Création d'une personne planifiable (E11, E14 ter), journalisée
 * (E16 ter, QA13) sans son nom (QA15). Homonymes autorisés (A4).
 */
class CreatePerson
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  array{last_name: string, first_name: string}  $data
     */
    public function __invoke(array $data, User $actor): Person
    {
        return DB::transaction(function () use ($data, $actor): Person {
            $person = Person::create(['last_name' => $data['last_name'], 'first_name' => $data['first_name']]);

            $this->logger->record(AuditEvent::PersonCreated, $actor, null, [
                'id' => $person->id,
                'label' => $person->auditLabel(),
            ]);

            return $person;
        });
    }
}
