<?php

namespace App\Http\Controllers\Planning;

use App\Actions\Planning\CreateManufacturingOrder;
use App\Actions\Planning\DeleteManufacturingOrder;
use App\Actions\Planning\UpdateManufacturingOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\ManufacturingOrderRequest;
use App\Http\Requests\Planning\VersionRequest;
use App\Http\Resources\ManufacturingOrderResource;
use App\Models\ManufacturingOrder;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gestion des OF depuis la frise (LC1, LC3 ; conception du lot C, § 3.3) :
 * création, modification, suppression, en JSON. Tous les rôles y ont accès
 * (G1) : pas de Policy, l'accès est contrôlé par le middleware auth et les
 * contrôles globaux.
 */
class ManufacturingOrderController extends Controller
{
    public function store(ManufacturingOrderRequest $request, CreateManufacturingOrder $create): JsonResponse
    {
        $order = $create($request->manufacturingOrderData(), $request->user());

        return $this->orderResponse($order, Response::HTTP_CREATED);
    }

    public function update(ManufacturingOrderRequest $request, ManufacturingOrder $manufacturingOrder, UpdateManufacturingOrder $update): JsonResponse
    {
        $order = $update($manufacturingOrder, $request->manufacturingOrderData(), $request->displayedVersion(), $request->user());

        return $this->orderResponse($order);
    }

    public function destroy(VersionRequest $request, ManufacturingOrder $manufacturingOrder, DeleteManufacturingOrder $delete): JsonResponse
    {
        $deletedOperations = $delete($manufacturingOrder, $request->displayedVersion(), $request->user());

        return response()->json(['deleted_operations' => $deletedOperations]);
    }

    private function orderResponse(ManufacturingOrder $order, int $status = Response::HTTP_OK): JsonResponse
    {
        return response()->json([
            'manufacturing_order' => (new ManufacturingOrderResource($order->loadCount('operations')))->resolve(),
        ], $status);
    }
}
