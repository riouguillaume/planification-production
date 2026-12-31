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
 * Suppression définitive d'une entrée RH, confirmée côté client (section 21,
 * LK3), avec concurrence optimiste. Seule la période est journalisée (LK8).
 */
class DeleteHrEntry
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(HrEntry $entry, int $version, User $actor): void
    {
        DB::transaction(function () use ($entry, $version, $actor): void {
            HrEntryGuard::lockPerson($entry->person_id);
            $current = HrEntryGuard::lockEntry($entry, $version);
            $current->delete();

            $this->logger->record(AuditEvent::HrEntryDeleted, $actor, null, [
                'period' => HalfDay::periodLabel($current->start_half_day, $current->end_half_day),
            ]);
        }, attempts: 3);
    }
}
