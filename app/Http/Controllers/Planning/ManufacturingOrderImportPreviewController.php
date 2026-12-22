<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\ManufacturingOrderImportRequest;
use App\Services\Altior\AltiorExport;
use App\Services\Altior\AltiorFileRefused;
use App\Services\Altior\IgnoredLine;
use App\Services\Altior\ManufacturingOrderImportPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Aperçu d'un import d'OF (spécification 003, I6, lot 2) : n'écrit rien, ni
 * en base, ni sur le disque, ni au journal (R15, R20).
 */
class ManufacturingOrderImportPreviewController extends Controller
{
    public function __invoke(ManufacturingOrderImportRequest $request): JsonResponse
    {
        try {
            $export = AltiorExport::read($request->importedFile()->getRealPath());
        } catch (AltiorFileRefused $refusal) {
            throw ValidationException::withMessages(['file' => $refusal->getMessage()]);
        }

        $plan = ManufacturingOrderImportPlan::for($export);

        return response()->json([
            'created' => count($plan->creations),
            'updated' => count($plan->updates),
            'unchanged' => $plan->unchanged,
            'ignored' => array_map(fn (IgnoredLine $ignored): array => [
                'line' => $ignored->line,
                'number' => $ignored->number,
                'reason' => $ignored->reason,
            ], $plan->ignored),
        ]);
    }
}
