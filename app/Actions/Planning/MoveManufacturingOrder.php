<?php

namespace App\Actions\Planning;

use App\Models\ManufacturingOrder;
use App\Services\Planning\ManufacturingOrderPositions;
use Illuminate\Support\Facades\DB;

/**
 * Déplacement d'une ligne d'OF (monter, descendre, glisser ; E2 quinquies,
 * LC4, C-21, C-22) dans l'ordre manuel commun à tous les utilisateurs.
 *
 * Seul l'OF déplacé change de place, par rapport à l'ancre dans l'ordre
 * enregistré au moment de l'action (QC23, C-25) : un déplacement fait
 * entre-temps par un autre utilisateur est conservé. Ni version (C-26) ni
 * journal (QC31).
 */
class MoveManufacturingOrder
{
    /**
     * Tentatives de la transaction : un interblocage entre deux écritures
     * simultanées de l'ordre est rejoué.
     */
    private const ATTEMPTS = 3;

    public function __construct(private readonly ManufacturingOrderPositions $positions) {}

    /**
     * @param  'before'|'after'  $placement
     * @return list<array{id: int, position: int}> ordre complet à jour
     */
    public function __invoke(ManufacturingOrder $manufacturingOrder, int $anchorId, string $placement): array
    {
        return DB::transaction(
            fn (): array => $this->positions->move($manufacturingOrder->id, $anchorId, $placement),
            self::ATTEMPTS,
        );
    }
}
