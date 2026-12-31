<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Http\Requests\Planning\HrEntryRules;
use App\Models\HrEntry;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Planning\HrEntryGuard;
use App\Support\HalfDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création d'une entrée RH (section 21, LK3, LK4). Le journal ne retient que
 * la période (LK8).
 */
class CreateHrEntry
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(int $personId, int $categoryId, int $start, int $end, User $actor): HrEntry
    {
        return DB::transaction(function () use ($personId, $categoryId, $start, $end, $actor): HrEntry {
            if (HrEntryGuard::lockPerson($personId)?->isActive() !== true) {
                throw ValidationException::withMessages(['person_id' => HrEntryRules::UNAVAILABLE_PERSON_MESSAGE]);
            }

            HrEntryGuard::ensureCategoryAvailable($categoryId);
            HrEntryGuard::ensureFree($personId, $start, $end);

            $entry = new HrEntry(['hr_category_id' => $categoryId, 'start_half_day' => $start, 'end_half_day' => $end]);
            $entry->person_id = $personId;
            $entry->save();

            $this->logger->record(AuditEvent::HrEntryCreated, $actor, null, ['period' => HalfDay::periodLabel($start, $end)]);

            return $entry->refresh();
        }, attempts: 3);
    }
}
