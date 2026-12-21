<?php

namespace App\Actions\Planning;

use App\Services\Planning\ManufacturingOrderPositions;
use Illuminate\Support\Facades\DB;

/**
 * « Rétablir le tri par numéro » (E2 quinquies, QC22, C-24) : remet tous
 * les OF, terminés compris, dans l'ordre naturel des numéros (C-20, C-58),
 * pour tous les utilisateurs. La confirmation est demandée par l'interface.
 * Ni version (C-26) ni journal (QC31).
 */
class ResetManufacturingOrderSorting
{
    /**
     * Tentatives de la transaction : un interblocage entre deux écritures
     * simultanées de l'ordre est rejoué.
     */
    private const ATTEMPTS = 3;

    public function __construct(private readonly ManufacturingOrderPositions $positions) {}

    /**
     * @return list<array{id: int, position: int}> ordre complet à jour
     */
    public function __invoke(): array
    {
        return DB::transaction(fn (): array => $this->positions->resetToNaturalOrder(), self::ATTEMPTS);
    }
}
