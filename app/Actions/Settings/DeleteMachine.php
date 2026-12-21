<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\Machine;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;

/**
 * Suppression réelle d'une machine (E14 septies, A-20).
 *
 * Au lot A, les affectations n'existent pas : la suppression est toujours
 * possible (QA7). Le refus pour une machine affectée (G3, A-22) sera ajouté
 * ici au lot E.
 */
class DeleteMachine
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(Machine $machine, User $actor): void
    {
        DB::transaction(function () use ($machine, $actor): void {
            $current = Machine::query()->lockForUpdate()->find($machine->getKey())
                ?? throw new SettingsItemMissing('settings.machines.index');

            $current->delete();

            $this->logger->record(AuditEvent::MachineDeleted, $actor, null, [
                'id' => $current->id,
                'label' => $current->name,
            ]);
        });
    }
}
