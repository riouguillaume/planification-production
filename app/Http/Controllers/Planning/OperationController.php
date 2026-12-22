<?php

namespace App\Http\Controllers\Planning;

use App\Actions\Planning\CreateOperation;
use App\Actions\Planning\DeleteOperation;
use App\Actions\Planning\UpdateOperation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\StoreOperationRequest;
use App\Http\Requests\Planning\UpdateOperationRequest;
use App\Http\Requests\Planning\VersionRequest;
use App\Http\Resources\OperationResource;
use App\Models\Operation;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Édition des opérations sur la frise (lot D : LD2 à LD7 ; conception des
 * lots D et E, § 3) : création, modification de la période, des affectations
 * (lot E, LE1) et du commentaire (LG1), suppression, en JSON. Tous les rôles
 * y ont accès (G1, D-17) : pas de Policy, l'accès est contrôlé par le middleware auth et les contrôles globaux.
 */
class OperationController extends Controller
{
    public function store(StoreOperationRequest $request, CreateOperation $create): JsonResponse
    {
        $operation = $create($request->manufacturingOrderId(), $request->operationTypeId(), $request->start(), $request->user());

        return $this->operationResponse($operation, Response::HTTP_CREATED);
    }

    public function update(UpdateOperationRequest $request, Operation $operation, UpdateOperation $update): JsonResponse
    {
        $operation = $update(
            $operation,
            $request->start(),
            $request->end(),
            $request->displayedVersion(),
            $request->user(),
            $request->peopleIds(),
            $request->machineIds(),
            $request->comment(),
        );

        return $this->operationResponse($operation);
    }

    public function destroy(VersionRequest $request, Operation $operation, DeleteOperation $delete): JsonResponse
    {
        $delete($operation, $request->displayedVersion(), $request->user());

        return response()->json(['deleted' => true]);
    }

    private function operationResponse(Operation $operation, int $status = Response::HTTP_OK): JsonResponse
    {
        // Commentaire échappé (< > & ' " en séquences \u, LG4).
        return response()->json(
            ['operation' => (new OperationResource($operation))->resolve()],
            $status,
            options: JsonResponse::DEFAULT_ENCODING_OPTIONS,
        );
    }
}
