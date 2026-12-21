<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Planning\LockedManufacturingOrder;
use Illuminate\Support\Facades\DB;

/**
 * Suppression définitive d'un OF, terminé ou non, et de toutes ses
 * opérations (E2 sexies, QC18, QC20, C-17), avec concurrence optimiste (G8,
 * LC8, C-26).
 *
 * Les opérations sont supprimées par la base (clé étrangère ON DELETE
 * CASCADE). Une seule entrée de journal, avec le nombre d'opérations
 * supprimées, sans entrée par opération (QC31, C-31).
 */
class DeleteManufacturingOrder
{
    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @return int nombre d'opérations supprimées avec l'OF
     */
    public function __invoke(ManufacturingOrder $manufacturingOrder, int $version, User $actor): int
    {
        return DB::transaction(function () use ($manufacturingOrder, $version, $actor): int {
            $order = LockedManufacturingOrder::at($manufacturingOrder, $version);
            $deletedOperations = $order->operations()->count();

            $order->delete();

            $this->logger->record(AuditEvent::ManufacturingOrderDeleted, $actor, null, [
                'id' => $order->id,
                'label' => $order->number,
                'deleted_operations' => $deletedOperations,
            ]);

            return $deletedOperations;
        });
    }
}
