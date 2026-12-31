<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Http\Requests\Planning\PlanningWindowRequest;
use App\Http\Resources\HrCategoryResource;
use App\Http\Resources\HrEntryResource;
use App\Http\Resources\MachineResource;
use App\Http\Resources\ManufacturingOrderResource;
use App\Http\Resources\OperationResource;
use App\Http\Resources\OperationTypeResource;
use App\Http\Resources\PersonResource;
use App\Services\Planning\PlanningWindowQuery;
use App\Support\HalfDay;
use Illuminate\Http\JsonResponse;

/**
 * Lecture d'une fenêtre de la frise en JSON (contrat figé, conception du
 * lot C, § 3.2, étendu par la conception des lots D et E, § 2). Sert les routes planning.window (action de l'utilisateur)
 * et planning.window.refresh (actualisation automatique, § 3.4). Les textes
 * libres (commentaire, LG4) y sont échappés : < > & ' " en séquences \u.
 */
class PlanningWindowController extends Controller
{
    public function __invoke(PlanningWindowRequest $request, PlanningWindowQuery $query): JsonResponse
    {
        [$start, $end] = $request->period();
        $data = $query->get($start, $end, $request->includeCompleted());

        return response()->json([
            'window' => [
                'start' => $start,
                'end' => $end,
                'today' => HalfDay::today(),
            ],
            'generated_at' => now(config('app.display_timezone'))->toIso8601String(),
            'operation_types' => OperationTypeResource::collection($data['operation_types']),
            'manufacturing_orders' => ManufacturingOrderResource::collection($data['manufacturing_orders']),
            'operations' => OperationResource::collection($data['operations']),
            'hr_entries' => HrEntryResource::collection($data['hr_entries']),
            'hr_categories' => HrCategoryResource::collection($data['hr_categories']),
            'people' => PersonResource::collection($data['people']),
            'machines' => MachineResource::collection($data['machines']),
        ], options: JsonResponse::DEFAULT_ENCODING_OPTIONS);
    }
}
