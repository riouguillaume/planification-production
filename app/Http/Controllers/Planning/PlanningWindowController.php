<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\PlanningWindowRequest;
use App\Http\Resources\ManufacturingOrderResource;
use App\Http\Resources\OperationResource;
use App\Http\Resources\OperationTypeResource;
use App\Services\Planning\PlanningWindowQuery;
use App\Support\HalfDay;
use Illuminate\Http\JsonResponse;

/**
 * Lecture d'une fenêtre de la frise en JSON (contrat figé, conception du
 * lot C, § 3.2). Sert les routes planning.window (action de l'utilisateur)
 * et planning.window.refresh (actualisation automatique, § 3.4).
 */
class PlanningWindowController extends Controller
{
    public function __invoke(PlanningWindowRequest $request, PlanningWindowQuery $query): JsonResponse
    {
        $start = $request->windowStart();
        $data = $query->get($start, $request->includeCompleted());

        return response()->json([
            'window' => [
                'start' => $start,
                'end' => $start + PlanningWindowQuery::LENGTH,
                'today' => HalfDay::today(),
            ],
            'generated_at' => now(config('app.display_timezone'))->toIso8601String(),
            'operation_types' => OperationTypeResource::collection($data['operation_types']),
            'manufacturing_orders' => ManufacturingOrderResource::collection($data['manufacturing_orders']),
            'operations' => OperationResource::collection($data['operations']),
        ]);
    }
}
