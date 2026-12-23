<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Http\Requests\Planning\UpdateOperationRequest;
use App\Models\Machine;
use App\Models\Operation;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Planning\LockedOperation;
use App\Services\Planning\OperationAuditDetails;
use App\Support\HalfDay;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modification d'une opération : période (étirement par un bord,
 * déplacement sur la ligne de son OF, saisie dans la fenêtre « Opération » :
 * E4, E10, LD3 à LD5, D-4, D-5, D-7) et affectations de personnes et de
 * machines (lot E : LE1, LE2, LE6), avec concurrence optimiste (LD8, D-10,
 * E-3) et journal (LD9, D-12, E-8). Le journal dit que les affectations ont
 * changé, sans citer les personnes ; seules les machines sont nommées (LE6).
 * De même, il dit que le commentaire a changé, sans en recopier le texte, qui
 * peut contenir des noms (LG3).
 *
 * - Affectations : null = inchangées ; liste (éventuellement vide) = état
 *   complet demandé, synchronisé dans la transaction.
 * - Commentaire : null = inchangé ; chaîne vide = retiré.
 * - Enregistrement sans aucun changement : succès, ni nouvelle version ni
 *   journal.
 * - Le type et l'OF d'une opération ne changent pas (LD4, LD5).
 * - La version de l'OF n'est pas modifiée (C-26, D-11).
 *
 * Les bornes (fin après le début, durée maximale) et les listes sont
 * validées par UpdateOperationRequest ; la base garde le filet CHECK
 * (end > start). Les ressources demandées sont relues sous verrou partagé :
 * une personne ou une machine supprimée depuis la validation est refusée
 * (422), et aucune ne peut être supprimée avant la fin de la transaction.
 *
 * Une personne inactive (ADR 0014) déjà affectée peut le rester ; elle ne
 * peut pas être ajoutée. Transaction rejouée en cas d'interblocage : une
 * modification de compte (UpdateAccount) verrouille le compte puis sa personne,
 * dans l'ordre inverse d'ici (personne, puis compte de l'auteur du journal).
 */
class UpdateOperation
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  list<int>|null  $peopleIds
     * @param  list<int>|null  $machineIds
     */
    public function __invoke(
        Operation $operation,
        int $start,
        int $end,
        int $version,
        User $actor,
        ?array $peopleIds = null,
        ?array $machineIds = null,
        ?string $comment = null,
    ): Operation {
        return DB::transaction(function () use ($operation, $start, $end, $version, $actor, $peopleIds, $machineIds, $comment): Operation {
            $current = LockedOperation::at($operation, $version);
            $oldPeriod = HalfDay::periodLabel($current->start_half_day, $current->end_half_day);

            $current->fill(['start_half_day' => $start, 'end_half_day' => $end]);
            $periodChanged = $current->isDirty();

            if ($comment !== null) {
                $current->comment = $comment === '' ? null : $comment;
            }

            $commentChanged = $current->isDirty('comment');

            $this->refuseInactivePeople($current, $peopleIds ?? []);

            $people = $peopleIds === null ? null : $this->sync(
                $current->people(),
                Person::class,
                $peopleIds,
                'people',
                UpdateOperationRequest::MISSING_PEOPLE_MESSAGE,
            );
            $machines = $machineIds === null ? null : $this->sync(
                $current->machines(),
                Machine::class,
                $machineIds,
                'machines',
                UpdateOperationRequest::MISSING_MACHINES_MESSAGE,
            );

            $assignmentsChanged = $this->changed($people) || $this->changed($machines);

            if (! $periodChanged && ! $assignmentsChanged && ! $commentChanged) {
                return $current;
            }

            $current->version++;
            $current->save();

            $newPeriod = HalfDay::periodLabel($current->start_half_day, $current->end_half_day);

            $this->logger->record(AuditEvent::OperationUpdated, $actor, null, array_filter([
                ...OperationAuditDetails::of($current),
                ...($periodChanged
                    ? ['old_period' => $oldPeriod, 'new_period' => $newPeriod]
                    : ['period' => $newPeriod]),
                // Aucun nom ni identifiant de personne dans le journal (LE6).
                'assignments' => $assignmentsChanged ? 'changed' : '',
                // Ni l'ancien texte ni le nouveau (LG3).
                'comment' => $commentChanged ? 'changed' : '',
                'machines_added' => $this->machineNames($machines['attached'] ?? []),
                'machines_removed' => $this->machineNames($machines['detached'] ?? []),
            ], fn (mixed $value): bool => $value !== ''));

            return $current;
        }, attempts: 3);
    }

    /**
     * @param  list<int>  $ids  personnes demandées
     */
    private function refuseInactivePeople(Operation $operation, array $ids): void
    {
        // Requête directe : la relation chargée ici fausserait la réponse après sync().
        $added = array_diff($ids, $operation->people()->pluck('people.id')->all());

        if ($added !== [] && Person::query()->with('user')->findMany($added)->contains(fn (Person $person): bool => ! $person->isActive())) {
            throw ValidationException::withMessages(['people' => UpdateOperationRequest::INACTIVE_PEOPLE_MESSAGE]);
        }
    }

    /**
     * Remplace les affectations par la liste demandée, après relecture sous
     * verrou partagé des ressources (existence garantie jusqu'à la fin de la
     * transaction, face à une suppression concurrente : LE5).
     *
     * @param  BelongsToMany<Person, Operation>|BelongsToMany<Machine, Operation>  $relation
     * @param  class-string<Person>|class-string<Machine>  $model
     * @param  list<int>  $ids
     * @return array{attached: list<int>, detached: list<int>}
     */
    private function sync(BelongsToMany $relation, string $model, array $ids, string $field, string $missingMessage): array
    {
        if ($ids !== [] && $model::query()->whereKey($ids)->sharedLock()->count() !== count($ids)) {
            throw ValidationException::withMessages([$field => $missingMessage]);
        }

        $changes = $relation->sync($ids);

        return [
            'attached' => array_map(intval(...), $changes['attached']),
            'detached' => array_map(intval(...), $changes['detached']),
        ];
    }

    /**
     * @param  array{attached: list<int>, detached: list<int>}|null  $changes
     */
    private function changed(?array $changes): bool
    {
        return $changes !== null && ($changes['attached'] !== [] || $changes['detached'] !== []);
    }

    /**
     * Noms de machines triés, joints par « , ».
     *
     * @param  list<int>  $ids
     */
    private function machineNames(array $ids): string
    {
        if ($ids === []) {
            return '';
        }

        return Machine::query()->whereKey($ids)->orderBy('name')->orderBy('id')->pluck('name')->implode(', ');
    }
}
