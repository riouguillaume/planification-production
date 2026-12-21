<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Models\Operation;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Planning\LockedOperation;
use App\Services\Planning\OperationAuditDetails;
use App\Support\HalfDay;
use Illuminate\Support\Facades\DB;

/**
 * Modification de la période d'une opération : étirement par un bord,
 * déplacement sur la ligne de son OF, ou saisie dans la fenêtre
 * « Opération » (E4, E10, LD3 à LD5, D-4, D-5, D-7), avec concurrence
 * optimiste (LD8, D-10) et journal (LD9, D-12).
 *
 * - Enregistrement sans changement : succès, ni nouvelle version ni journal.
 * - Le type et l'OF d'une opération ne changent pas (LD4, LD5).
 * - La version de l'OF n'est pas modifiée (C-26, D-11).
 *
 * Les bornes (fin après le début, durée maximale) sont validées par
 * UpdateOperationRequest ; la base garde le filet CHECK (end > start).
 */
class UpdateOperation
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(Operation $operation, int $start, int $end, int $version, User $actor): Operation
    {
        return DB::transaction(function () use ($operation, $start, $end, $version, $actor): Operation {
            $current = LockedOperation::at($operation, $version);
            $oldPeriod = HalfDay::periodLabel($current->start_half_day, $current->end_half_day);

            $current->fill(['start_half_day' => $start, 'end_half_day' => $end]);

            if (! $current->isDirty()) {
                return $current;
            }

            $current->version++;
            $current->save();

            $this->logger->record(AuditEvent::OperationUpdated, $actor, null, [
                ...OperationAuditDetails::of($current),
                'old_period' => $oldPeriod,
                'new_period' => HalfDay::periodLabel($current->start_half_day, $current->end_half_day),
            ]);

            return $current;
        });
    }
}
