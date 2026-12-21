<?php

namespace App\Http\Controllers\Planning;

use App\Actions\Planning\ResetManufacturingOrderSorting;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

/**
 * « Rétablir le tri par numéro » depuis la frise (C-24 ; conception du
 * lot C, § 3.3), en JSON : la réponse porte l'ordre complet à jour. Tous les
 * rôles y ont accès (G1). Aucune donnée en entrée.
 */
class ManufacturingOrderSortingController extends Controller
{
    public function store(ResetManufacturingOrderSorting $reset): JsonResponse
    {
        return response()->json(['manufacturing_orders' => $reset()]);
    }
}
