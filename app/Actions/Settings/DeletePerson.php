<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\LinkedPersonProtected;
use App\Exceptions\SettingsItemMissing;
use App\Exceptions\SettingsResourceAssigned;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Suppression réelle d'une personne (E14 septies, A-16, QA15).
 *
 * Une personne affectée à au moins une opération, quel que soit l'état de
 * l'OF, n'est pas supprimée (G3, LE5, A-22, E-7) : refus avec le nombre
 * d'opérations. Le contrôle se fait sous verrou de la personne ; une
 * affectation en cours d'enregistrement verrouille la personne en partage
 * (UpdateOperation) et ne peut donc pas lui échapper. Filet : la clé
 * étrangère operation_person.person_id (ON DELETE RESTRICT) refuse la
 * suppression, traduite en même refus. Il en va de même d'une personne qui a
 * une entrée RH (LK7).
 *
 * Une personne liée à un compte ne se supprime qu'une fois inactive (ADR 0014).
 *
 * Rejouée en cas d'interblocage : RemoveAccount verrouille les comptes, dont
 * celui de l'auteur, puis la personne.
 *
 * Le journal ne garde que le numéro de la personne, jamais son nom (QA15).
 */
class DeletePerson
{
    /**
     * Code d'erreur MySQL d'une ligne parente encore référencée.
     */
    private const MYSQL_ROW_IS_REFERENCED = 1451;

    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(Person $person, User $actor): void
    {
        DB::transaction(function () use ($person, $actor): void {
            $current = Person::query()->lockForUpdate()->find($person->getKey())
                ?? throw new SettingsItemMissing('settings.people.index');

            if ($current->isLinked() && $current->isActive()) {
                throw LinkedPersonProtected::delete();
            }

            $this->refuseIfPlanned($current);

            try {
                $current->delete();
            } catch (QueryException $exception) {
                if (($exception->errorInfo[1] ?? null) !== self::MYSQL_ROW_IS_REFERENCED) {
                    throw $exception;
                }

                $this->refuseIfPlanned($current);

                throw $exception;
            }

            $this->logger->record(AuditEvent::PersonDeleted, $actor, null, [
                'id' => $current->id,
                'label' => $current->auditLabel(),
            ]);
        }, attempts: 3);
    }

    private function refuseIfPlanned(Person $person): void
    {
        $operations = $person->operations()->count();
        $hrEntries = $person->hrEntries()->count();

        if ($operations + $hrEntries > 0) {
            throw SettingsResourceAssigned::person($operations, $hrEntries);
        }
    }
}
