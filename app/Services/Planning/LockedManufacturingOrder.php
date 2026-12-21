<?php

namespace App\Services\Planning;

use App\Exceptions\ManufacturingOrderMissing;
use App\Exceptions\ManufacturingOrderStale;
use App\Models\ManufacturingOrder;

/**
 * Relecture sous verrou d'un OF avant une écriture (concurrence optimiste,
 * G8 ; conception du lot C, § 2.4). À appeler dans une transaction : le
 * verrou est tenu jusqu'à sa fin.
 *
 * - OF supprimé entre-temps : ManufacturingOrderMissing (404, C-27) ;
 * - version affichée dépassée : ManufacturingOrderStale (409, C-26).
 */
final class LockedManufacturingOrder
{
    public static function at(ManufacturingOrder $order, int $displayedVersion): ManufacturingOrder
    {
        $locked = ManufacturingOrder::query()->lockForUpdate()->find($order->getKey())
            ?? throw new ManufacturingOrderMissing;

        if ($locked->version !== $displayedVersion) {
            throw new ManufacturingOrderStale($locked);
        }

        return $locked;
    }
}
