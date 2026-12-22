<?php

namespace App\Exceptions;

use App\Http\Resources\ManufacturingOrderImportPreviewResource;
use App\Services\Altior\ManufacturingOrderImportPlan;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Import confirmé alors qu'un OF concerné, ou le fichier, a changé depuis
 * l'aperçu (003, R14, R15) : rien n'est écrit, la réponse porte le nouvel
 * aperçu.
 *
 * Conflit métier normal, pas une erreur de l'application : jamais consigné
 * dans les journaux techniques (ShouldntReport).
 */
class ManufacturingOrderImportChanged extends RuntimeException implements ShouldntReport
{
    public const MESSAGE = "Des OF ou le fichier ont changé depuis l'aperçu : rien n'a été importé. Vérifiez le nouvel aperçu, puis confirmez de nouveau.";

    public function __construct(private readonly ManufacturingOrderImportPlan $plan)
    {
        parent::__construct(self::MESSAGE);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => self::MESSAGE,
            'code' => 'import_changed',
            'preview' => (new ManufacturingOrderImportPreviewResource($this->plan))->toArray($request),
        ], Response::HTTP_CONFLICT);
    }
}
