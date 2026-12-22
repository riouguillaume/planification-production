<?php

namespace App\Http\Controllers\Planning;

use App\Actions\Planning\ImportManufacturingOrders;
use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\ManufacturingOrderImportConfirmationRequest;
use App\Services\Altior\AltiorFileRefused;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Import confirmé d'un export Altior (spécification 003, lot 3). Le fichier
 * est relu depuis le dossier temporaire de PHP, sans être conservé (R15).
 */
class ManufacturingOrderImportController extends Controller
{
    public function __invoke(ManufacturingOrderImportConfirmationRequest $request, ImportManufacturingOrders $import): JsonResponse
    {
        try {
            $plan = $import($request->export(), $request->fingerprint(), $request->user());
        } catch (AltiorFileRefused $refusal) {
            throw ValidationException::withMessages(['file' => $refusal->getMessage()]);
        }

        return response()->json([
            'created' => count($plan->creations),
            'updated' => count($plan->updates),
            'unchanged' => count($plan->unchanged),
            'ignored' => count($plan->ignored),
        ]);
    }
}
