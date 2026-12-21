<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Planning\LockedManufacturingOrder;
use Illuminate\Support\Facades\DB;

/**
 * Passage d'un OF à l'état terminé (E2 bis, QC18, C-18), sans confirmation,
 * avec concurrence optimiste (G8, LC8, C-26) et journal (QC31, C-31).
 * L'OF garde sa place et ses opérations (QC19, C-19).
 *
 * Un OF déjà terminé est laissé tel quel, sans journal.
 */
class CompleteManufacturingOrder
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(ManufacturingOrder $manufacturingOrder, int $version, User $actor): ManufacturingOrder
    {
        return DB::transaction(function () use ($manufacturingOrder, $version, $actor): ManufacturingOrder {
            $order = LockedManufacturingOrder::at($manufacturingOrder, $version);

            if ($order->isCompleted()) {
                return $order;
            }

            $order->completed_at = now();
            $order->version++;
            $order->save();

            $this->logger->record(AuditEvent::ManufacturingOrderCompleted, $actor, null, [
                'id' => $order->id,
                'label' => $order->number,
            ]);

            return $order;
        });
    }
}
