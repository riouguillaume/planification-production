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
 * Suppression définitive d'une opération, confirmée côté client (E2 sexies,
 * E10, LD6, D-8), avec concurrence optimiste (LD8, D-10) et journal (LD9,
 * D-12). La version de l'OF n'est pas modifiée (C-26, D-11).
 */
class DeleteOperation
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(Operation $operation, int $version, User $actor): void
    {
        DB::transaction(function () use ($operation, $version, $actor): void {
            $current = LockedOperation::at($operation, $version);
            $details = OperationAuditDetails::of($current);

            $current->delete();

            $this->logger->record(AuditEvent::OperationDeleted, $actor, null, [
                ...$details,
                'period' => HalfDay::periodLabel($current->start_half_day, $current->end_half_day),
            ]);
        });
    }
}
