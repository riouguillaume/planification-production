<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Models\Machine;
use App\Models\User;
use App\Rules\UniqueMachineName;
use App\Services\AuditLogger;
use App\Services\ChangedValues;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modification du nom et du descriptif d'une machine (E11, A-19).
 *
 * Le dernier enregistrement l'emporte (A8, G8). La relecture sous verrou
 * rend exactes les anciennes valeurs journalisées ; une machine supprimée
 * entre-temps est signalée (QA9). Un enregistrement sans changement n'est
 * pas journalisé (réponse O3).
 */
class UpdateMachine
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  array{name: string, description: string|null}  $data
     */
    public function __invoke(Machine $machine, array $data, User $actor): Machine
    {
        try {
            return DB::transaction(function () use ($machine, $data, $actor): Machine {
                $current = Machine::query()->lockForUpdate()->find($machine->getKey())
                    ?? throw new SettingsItemMissing('settings.machines.index');

                $current->fill(['name' => $data['name'], 'description' => $data['description']]);

                if (! $current->isDirty()) {
                    return $current;
                }

                $changes = ChangedValues::of($current);
                $current->save();

                $this->logger->record(AuditEvent::MachineUpdated, $actor, null, [
                    'id' => $current->id,
                    'label' => $current->name,
                    ...$changes,
                ]);

                return $current;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['name' => UniqueMachineName::MESSAGE]);
        }
    }
}
