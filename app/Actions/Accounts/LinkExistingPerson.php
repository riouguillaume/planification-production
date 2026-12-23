<?php

namespace App\Actions\Accounts;

use App\Enums\AuditEvent;
use App\Http\Requests\Admin\StoreAccountRequest;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Validation\ValidationException;

/**
 * Lie un compte qui vient d'être créé à une personne déjà saisie à la main,
 * au lieu d'en créer une seconde (LR9, ADR 0014). La personne garde sa fiche
 * et ses opérations ; son nom prend l'écriture exacte de celui du compte.
 *
 * À appeler dans la transaction de création du compte. La personne est relue
 * sous verrou : supprimée, renommée ou liée entre-temps, elle est refusée et
 * le compte n'est pas créé.
 */
class LinkExistingPerson
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(User $account, int $personId, User $actor): void
    {
        $person = Person::query()
            ->manualNamed($account->last_name, $account->first_name)
            ->lockForUpdate()
            ->find($personId)
            ?? throw ValidationException::withMessages(['person' => StoreAccountRequest::PERSON_UNAVAILABLE_MESSAGE]);

        $person->fill(['last_name' => $account->last_name, 'first_name' => $account->first_name]);
        $person->forceFill(['user_id' => $account->getKey()])->save();

        $this->logger->record(AuditEvent::PersonLinked, $actor, null, [
            'id' => $person->id,
            'label' => $person->auditLabel(),
        ]);
    }
}
