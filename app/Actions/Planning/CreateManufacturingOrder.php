<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Rules\UniqueManufacturingOrderNumber;
use App\Services\AuditLogger;
use App\Services\Planning\ManufacturingOrderPositions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création d'un OF depuis la frise (E1, E2, E2 ter, LC3, QC14, C-13),
 * journalisée (QC31, C-31).
 *
 * Le nouvel OF va toujours en fin de liste (QC15, C-13), position calculée
 * sous verrou de l'ordre (conception du lot C, § 2.3).
 */
class CreateManufacturingOrder
{
    /**
     * Tentatives de la transaction : un interblocage entre deux écritures
     * simultanées de l'ordre (table vide notamment) est rejoué.
     */
    private const ATTEMPTS = 3;

    public function __construct(
        private readonly AuditLogger $logger,
        private readonly ManufacturingOrderPositions $positions,
    ) {}

    /**
     * @param  array{number: string, description: string|null, customer?: string|null, delivery_date?: string|null}  $data
     */
    public function __invoke(array $data, User $actor): ManufacturingOrder
    {
        try {
            return DB::transaction(function () use ($data, $actor): ManufacturingOrder {
                $order = new ManufacturingOrder($data);
                $order->position = $this->positions->endOfList();
                $order->save();

                $this->logger->record(AuditEvent::ManufacturingOrderCreated, $actor, null, [
                    'id' => $order->id,
                    'label' => $order->number,
                ]);

                return $order->refresh();
            }, self::ATTEMPTS);
        } catch (UniqueConstraintViolationException) {
            // Deux créations simultanées du même numéro : l'index UNIQUE
            // refuse la seconde.
            throw ValidationException::withMessages(['number' => UniqueManufacturingOrderNumber::MESSAGE]);
        }
    }
}
