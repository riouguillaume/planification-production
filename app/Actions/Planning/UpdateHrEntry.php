<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Models\HrEntry;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Planning\HrEntryGuard;
use App\Support\HalfDay;
use Illuminate\Support\Facades\DB;

/**
 * Modification de la catégorie et de la période d'une entrée RH (section 21,
 * LK3, LK4), avec concurrence optimiste.
 *
 * Seul ce qui change est contrôlé : une catégorie archivée depuis peut rester,
 * comme une période que la fusion de deux fiches a fait se chevaucher. Un
 * enregistrement sans changement ne crée ni version ni entrée de journal, qui
 * ne cite ni la personne ni la catégorie (LK8).
 */
class UpdateHrEntry
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(HrEntry $entry, int $categoryId, int $start, int $end, int $version, User $actor): HrEntry
    {
        return DB::transaction(function () use ($entry, $categoryId, $start, $end, $version, $actor): HrEntry {
            // Une fusion entre-temps change la personne et la version : lockEntry() la signale.
            HrEntryGuard::lockPerson($entry->person_id);
            $current = HrEntryGuard::lockEntry($entry, $version);
            $oldPeriod = HalfDay::periodLabel($current->start_half_day, $current->end_half_day);

            $current->fill(['hr_category_id' => $categoryId, 'start_half_day' => $start, 'end_half_day' => $end]);
            $categoryChanged = $current->isDirty('hr_category_id');
            $periodChanged = $current->isDirty(['start_half_day', 'end_half_day']);

            if (! $categoryChanged && ! $periodChanged) {
                return $current;
            }

            if ($categoryChanged) {
                HrEntryGuard::ensureCategoryAvailable($categoryId);
            }

            if ($periodChanged) {
                HrEntryGuard::ensureFree($current->person_id, $start, $end, $current);
            }

            $current->version++;
            $current->save();

            $newPeriod = HalfDay::periodLabel($start, $end);

            $this->logger->record(AuditEvent::HrEntryUpdated, $actor, null, [
                ...($periodChanged ? ['old_period' => $oldPeriod, 'new_period' => $newPeriod] : ['period' => $newPeriod]),
                ...($categoryChanged ? ['category' => 'changed'] : []),
            ]);

            return $current;
        }, attempts: 3);
    }
}
