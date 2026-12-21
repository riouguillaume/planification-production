<?php

namespace App\Http\Controllers\Planning;

use App\Actions\Planning\MoveManufacturingOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\MoveManufacturingOrderRequest;
use App\Models\ManufacturingOrder;
use Illuminate\Http\JsonResponse;

/**
 * Déplacement d'une ligne d'OF depuis la frise (C-21, C-22 ; conception du
 * lot C, § 3.3), en JSON : la réponse porte l'ordre complet à jour. Tous les
 * rôles y ont accès (G1).
 */
class ManufacturingOrderPositionController extends Controller
{
    public function update(MoveManufacturingOrderRequest $request, ManufacturingOrder $manufacturingOrder, MoveManufacturingOrder $move): JsonResponse
    {
        $order = $move($manufacturingOrder, $request->anchorId(), $request->placement());

        return response()->json(['manufacturing_orders' => $order]);
    }
}
