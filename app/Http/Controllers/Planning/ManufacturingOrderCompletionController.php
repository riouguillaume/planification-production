<?php

namespace App\Http\Controllers\Planning;

use App\Actions\Planning\CompleteManufacturingOrder;
use App\Actions\Planning\ReopenManufacturingOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\VersionRequest;
use App\Http\Resources\ManufacturingOrderResource;
use App\Models\ManufacturingOrder;
use Illuminate\Http\JsonResponse;

/**
 * Passage d'un OF à l'état terminé (store) et réouverture (destroy) depuis
 * la frise (E2 bis, C-18 ; conception du lot C, § 3.3), en JSON. Tous les
 * rôles y ont accès (G1).
 */
class ManufacturingOrderCompletionController extends Controller
{
    public function store(VersionRequest $request, ManufacturingOrder $manufacturingOrder, CompleteManufacturingOrder $complete): JsonResponse
    {
        $order = $complete($manufacturingOrder, $request->displayedVersion(), $request->user());

        return $this->orderResponse($order);
    }

    public function destroy(VersionRequest $request, ManufacturingOrder $manufacturingOrder, ReopenManufacturingOrder $reopen): JsonResponse
    {
        $order = $reopen($manufacturingOrder, $request->displayedVersion(), $request->user());

        return $this->orderResponse($order);
    }

    private function orderResponse(ManufacturingOrder $order): JsonResponse
    {
        return response()->json([
            'manufacturing_order' => (new ManufacturingOrderResource($order->loadCount('operations')))->resolve(),
        ]);
    }
}
