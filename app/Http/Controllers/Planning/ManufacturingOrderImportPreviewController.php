<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\ManufacturingOrderImportRequest;
use App\Http\Resources\ManufacturingOrderImportPreviewResource;
use App\Services\Altior\ManufacturingOrderImportPlan;
use Illuminate\Http\JsonResponse;

/**
 * Aperçu d'un import d'OF (spécification 003, I6) : n'écrit rien, ni en base,
 * ni sur le disque, ni au journal (R15, R20).
 */
class ManufacturingOrderImportPreviewController extends Controller
{
    public function __invoke(ManufacturingOrderImportRequest $request): JsonResponse
    {
        $plan = ManufacturingOrderImportPlan::for($request->export());

        return response()->json((new ManufacturingOrderImportPreviewResource($plan))->resolve($request));
    }
}
