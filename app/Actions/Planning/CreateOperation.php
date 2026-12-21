<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Exceptions\ManufacturingOrderMissing;
use App\Http\Requests\Planning\StoreOperationRequest;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\HalfDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création d'une opération d'une demi-journée sur la ligne d'un OF, par
 * dépôt d'une pastille de la palette ou au clavier (E7, E8, LD2, LD7, D-2,
 * D-3), journalisée (LD9, D-12).
 *
 * L'OF et le type sont relus sous verrou partagé : une suppression de l'OF
 * ou un archivage du type simultanés attendent la fin de la création, ou la
 * précèdent et la font refuser :
 * - OF disparu : ManufacturingOrderMissing (404 « Cet OF n'existe plus. »,
 *   C-27) ;
 * - type disparu ou archivé entre la validation et l'écriture : refus de
 *   validation sur operation_type_id (critère 11 de la section 6).
 *
 * Un OF terminé accepte une opération (LD2, cohérent avec QC18). La version
 * de l'OF n'est pas modifiée (C-26, D-11).
 */
class CreateOperation
{
    /**
     * Tentatives de la transaction : un interblocage avec une écriture
     * simultanée sur le même OF ou le même type est rejoué.
     */
    private const ATTEMPTS = 3;

    public function __construct(private readonly AuditLogger $logger) {}

    public function __invoke(int $manufacturingOrderId, int $operationTypeId, int $start, User $actor): Operation
    {
        return DB::transaction(function () use ($manufacturingOrderId, $operationTypeId, $start, $actor): Operation {
            $order = ManufacturingOrder::query()->sharedLock()->find($manufacturingOrderId)
                ?? throw new ManufacturingOrderMissing;

            $type = OperationType::query()->sharedLock()->find($operationTypeId);

            if ($type === null || $type->isArchived()) {
                throw ValidationException::withMessages([
                    'operation_type_id' => StoreOperationRequest::UNAVAILABLE_TYPE_MESSAGE,
                ]);
            }

            $operation = new Operation([
                'operation_type_id' => $type->id,
                'start_half_day' => $start,
                'end_half_day' => $start + 1,
            ]);
            $operation->manufacturing_order_id = $order->id;
            $operation->save();

            $this->logger->record(AuditEvent::OperationCreated, $actor, null, [
                'id' => $operation->id,
                'manufacturing_order_number' => $order->number,
                'operation_type' => $type->name,
                'period' => HalfDay::periodLabel($operation->start_half_day, $operation->end_half_day),
            ]);

            return $operation->refresh();
        }, self::ATTEMPTS);
    }
}
