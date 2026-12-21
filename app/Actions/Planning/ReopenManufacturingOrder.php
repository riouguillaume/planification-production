<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Planning\LockedManufacturingOrder;
use Illuminate\Support\Facades\DB;

/**
 * Réouverture d'un OF terminé (E2 bis, C-18), avec concurrence optimiste
 * (G8, LC8, C-26) et journal (QC31, C-31). L'OF retrouve sa place, qu'il
 * n'a jamais quittée (QC19, C-19).
 *
 * Un OF non terminé est laissé tel quel, sans journal.
 */
class ReopenManufacturingOrder
{
    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(ManufacturingOrder $manufacturingOrder, int $version, User $actor): ManufacturingOrder
    {
        return DB::transaction(function () use ($manufacturingOrder, $version, $actor): ManufacturingOrder {
            $order = LockedManufacturingOrder::at($manufacturingOrder, $version);

            if (! $order->isCompleted()) {
                return $order;
            }

            $order->completed_at = null;
            $order->version++;
            $order->save();

            $this->logger->record(AuditEvent::ManufacturingOrderReopened, $actor, null, [
                'id' => $order->id,
                'label' => $order->number,
            ]);

            return $order;
        });
    }
}
