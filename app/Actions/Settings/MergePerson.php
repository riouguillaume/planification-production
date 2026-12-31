<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\LinkedPersonProtected;
use App\Exceptions\SettingsItemMissing;
use App\Http\Requests\Settings\MergePersonRequest;
use App\Models\Operation;
use App\Models\Person;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Fusion d'une fiche saisie à la main dans une personne liée à un compte
 * (LR10, ADR 0014) : ses opérations sont réaffectées à la personne liée, puis
 * la fiche est supprimée. Aucune opération n'est supprimée ; si les deux
 * personnes figurent sur la même, la personne liée y reste une seule fois.
 *
 * Ses entrées RH sont réaffectées de même (LK7).
 *
 * La version de chaque opération ou entrée réaffectée augmente : une fenêtre
 * « Opération » ouverte avant la fusion est signalée périmée (G8, LD8).
 *
 * Verrous : personnes, opérations, affectations, puis entrées RH. Le verrou des personnes
 * empêche toute nouvelle affectation de la fiche. UpdateOperation verrouille
 * dans l'ordre inverse (opération, puis personne) : les deux transactions
 * sont rejouées en cas d'interblocage. Le compte de la personne liée est lu
 * sans verrou : désactivé au même instant, il donne le même résultat que s'il
 * l'avait été juste après la fusion.
 */
class MergePerson
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @return array{operations: int, hr_entries: int} éléments de la fiche supprimée, réaffectés
     */
    public function __invoke(Person $person, int $targetId, User $actor): array
    {
        return DB::transaction(function () use ($person, $targetId, $actor): array {
            $locked = Person::query()
                ->whereKey([$person->getKey(), $targetId])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $source = $locked->get($person->getKey()) ?? throw new SettingsItemMissing('settings.people.index');

            if ($source->isLinked()) {
                throw LinkedPersonProtected::merge();
            }

            $target = $locked->get($targetId);

            if ($target === null || ! $target->isLinked() || ! $target->isActive()) {
                throw ValidationException::withMessages(['target' => MergePersonRequest::UNAVAILABLE_TARGET_MESSAGE]);
            }

            $moved = $this->moveOperations($source, $target);
            // Un chevauchement avec une entrée RH de la cible est conservé (LK4).
            $movedEntries = $source->hrEntries()->increment('version', 1, ['person_id' => $target->id]);
            $source->delete();

            // Numéros seulement, jamais de nom (QA15) ; pas de nombre d'entrées
            // RH, qui serait rattaché à une personne (LK8).
            $this->logger->record(AuditEvent::PersonMerged, $actor, null, [
                'id' => $source->id,
                'label' => $source->auditLabel(),
                'merged_into' => $target->auditLabel(),
                'moved_operations' => $moved,
            ]);

            return ['operations' => $moved, 'hr_entries' => $movedEntries];
        }, attempts: 3);
    }

    private function moveOperations(Person $source, Person $target): int
    {
        Operation::query()
            ->whereKey($source->operations()->pluck('operations.id')->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get(['id']);

        // Relecture sous verrou : une affectation a pu être retirée pendant l'attente.
        $assignments = DB::table('operation_person');
        $ids = $assignments->clone()->where('person_id', $source->id)->lockForUpdate()->pluck('operation_id')->all();

        if ($ids === []) {
            return 0;
        }

        $target->operations()->syncWithoutDetaching($ids);
        $assignments->clone()->where('person_id', $source->id)->delete();
        Operation::query()->whereKey($ids)->increment('version');

        return count($ids);
    }
}
