<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Models\Machine;
use App\Models\User;
use App\Rules\UniqueMachineName;
use App\Services\AuditLogger;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création d'une machine (E11, E14 ter), journalisée (E16 ter, QA13).
 */
class CreateMachine
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @param  array{name: string, description: string|null}  $data
     */
    public function __invoke(array $data, User $actor): Machine
    {
        try {
            return DB::transaction(function () use ($data, $actor): Machine {
                $machine = Machine::create(['name' => $data['name'], 'description' => $data['description']]);

                $this->logger->record(AuditEvent::MachineCreated, $actor, null, [
                    'id' => $machine->id,
                    'label' => $machine->name,
                ]);

                return $machine;
            });
        } catch (UniqueConstraintViolationException) {
            // Deux créations simultanées du même nom : l'index UNIQUE refuse
            // la seconde (docs/DATABASE.md, « Concurrence du paramétrage »).
            throw ValidationException::withMessages(['name' => UniqueMachineName::MESSAGE]);
        }
    }
}
