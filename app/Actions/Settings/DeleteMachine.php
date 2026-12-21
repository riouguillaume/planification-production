<?php

namespace App\Actions\Settings;

use App\Enums\AuditEvent;
use App\Exceptions\SettingsItemMissing;
use App\Exceptions\SettingsResourceAssigned;
use App\Models\Machine;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/**
 * Suppression réelle d'une machine (E14 septies, A-20).
 *
 * Une machine affectée à au moins une opération, quel que soit l'état de
 * l'OF, n'est pas supprimée (G3, LE5, A-22, E-7) : refus avec le nombre
 * d'opérations. Le contrôle se fait sous verrou de la machine ; une
 * affectation en cours d'enregistrement verrouille la machine en partage
 * (UpdateOperation) et ne peut donc pas lui échapper. Filet : la clé
 * étrangère machine_operation.machine_id (ON DELETE RESTRICT) refuse la
 * suppression, traduite en même refus.
 */
class DeleteMachine
{
    /**
     * Code d'erreur MySQL d'une ligne parente encore référencée.
     */
    private const MYSQL_ROW_IS_REFERENCED = 1451;

    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(Machine $machine, User $actor): void
    {
        DB::transaction(function () use ($machine, $actor): void {
            $current = Machine::query()->lockForUpdate()->find($machine->getKey())
                ?? throw new SettingsItemMissing('settings.machines.index');

            $this->refuseIfAssigned($current);

            try {
                $current->delete();
            } catch (QueryException $exception) {
                if (($exception->errorInfo[1] ?? null) !== self::MYSQL_ROW_IS_REFERENCED) {
                    throw $exception;
                }

                throw SettingsResourceAssigned::machine(max(1, $current->operations()->count()));
            }

            $this->logger->record(AuditEvent::MachineDeleted, $actor, null, [
                'id' => $current->id,
                'label' => $current->name,
            ]);
        });
    }

    private function refuseIfAssigned(Machine $machine): void
    {
        $operations = $machine->operations()->count();

        if ($operations > 0) {
            throw SettingsResourceAssigned::machine($operations);
        }
    }
}
