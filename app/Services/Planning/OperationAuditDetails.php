<?php

namespace App\Services\Planning;

use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;

/**
 * Métadonnées de journal communes aux écritures d'opérations (LD9, D-12) :
 * identifiant, numéro de l'OF et nom du type, tels qu'ils sont au moment de
 * l'écriture. Valeurs scalaires uniquement ; aucune clé contenant « code ».
 */
final class OperationAuditDetails
{
    /**
     * @return array{id: int, manufacturing_order_number: string, operation_type: string}
     */
    public static function of(Operation $operation): array
    {
        return [
            'id' => $operation->id,
            'manufacturing_order_number' => (string) ManufacturingOrder::query()
                ->whereKey($operation->manufacturing_order_id)
                ->value('number'),
            'operation_type' => (string) OperationType::query()
                ->whereKey($operation->operation_type_id)
                ->value('name'),
        ];
    }
}
