<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Rules\UniqueManufacturingOrderNumber;
use App\Services\AuditLogger;
use App\Services\ChangedValues;
use App\Services\Planning\LockedManufacturingOrder;
use App\Services\Planning\ManufacturingOrderPositions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Modification du numéro, de la description, du client et du délai d'un OF,
 * terminé ou non (LC1, QC18, C-16 ; 003, R21), avec concurrence optimiste
 * (G8, C-26) et journal (QC31, C-31).
 *
 * - Enregistrement sans changement : succès, ni nouvelle version ni journal.
 * - Numéro changé au sens de G6 (casse, accents, espaces de bord ignorés) :
 *   l'OF passe en fin de liste (QC16, LC10). La comparaison est celle de la
 *   base (collation de la colonne), la même que celle de l'unicité.
 *   Un changement de casse est enregistré mais ne déplace pas l'OF.
 */
class UpdateManufacturingOrder
{
    /**
     * Tentatives de la transaction : un interblocage avec une autre écriture
     * de l'ordre (verrou de l'OF, puis de toutes les lignes) est rejoué.
     */
    private const ATTEMPTS = 3;

    public function __construct(
        private readonly AuditLogger $logger,
        private readonly ManufacturingOrderPositions $positions,
    ) {}

    /**
     * @param  array{number: string, description: string|null, customer?: string|null, delivery_date?: string|null}  $data
     */
    public function __invoke(ManufacturingOrder $manufacturingOrder, array $data, int $version, User $actor): ManufacturingOrder
    {
        try {
            return DB::transaction(function () use ($manufacturingOrder, $data, $version, $actor): ManufacturingOrder {
                $order = LockedManufacturingOrder::at($manufacturingOrder, $version);
                $order->fill($data);

                if (! $order->isDirty()) {
                    return $order;
                }

                $changes = ChangedValues::of($order);

                if ($order->isDirty('number') && ! $this->sameNumber($order)) {
                    $order->position = $this->positions->endOfList();
                }

                $order->version++;
                $order->save();

                $this->logger->record(AuditEvent::ManufacturingOrderUpdated, $actor, null, [
                    'id' => $order->id,
                    'label' => $order->number,
                    ...$changes,
                ]);

                return $order;
            }, self::ATTEMPTS);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['number' => UniqueManufacturingOrderNumber::MESSAGE]);
        }
    }

    /**
     * Le nouveau numéro (pas encore enregistré) est-il le même que
     * l'ancien au sens de G6 ?
     */
    private function sameNumber(ManufacturingOrder $order): bool
    {
        return ManufacturingOrder::query()
            ->whereKey($order->getKey())
            ->where('number', $order->number)
            ->exists();
    }
}
