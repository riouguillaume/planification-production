<?php

namespace App\Services\Planning;

use App\Exceptions\OperationMissing;
use App\Exceptions\OperationStale;
use App\Models\Operation;

/**
 * Relecture sous verrou d'une opération avant une écriture (concurrence
 * optimiste, G8, LD8 ; conception des lots D et E, § 3). À appeler dans une
 * transaction : le verrou est tenu jusqu'à sa fin.
 *
 * - opération supprimée entre-temps : OperationMissing (404, D-10) ;
 * - version affichée dépassée : OperationStale (409, D-10).
 */
final class LockedOperation
{
    public static function at(Operation $operation, int $displayedVersion): Operation
    {
        $locked = Operation::query()->lockForUpdate()->find($operation->getKey())
            ?? throw new OperationMissing;

        if ($locked->version !== $displayedVersion) {
            throw new OperationStale($locked);
        }

        return $locked;
    }
}
