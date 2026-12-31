<?php

namespace App\Exceptions;

use App\Http\Resources\HrEntryResource;
use App\Models\HrEntry;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entrée RH modifiée par un autre utilisateur depuis son affichage (section
 * 21, HR-6) : la réponse porte l'entrée actuelle, comme OperationStale.
 * Conflit métier normal, jamais consigné.
 */
class HrEntryStale extends RuntimeException implements ShouldntReport
{
    public const MESSAGE = 'Cette entrée RH a été modifiée par un autre utilisateur.';

    public function __construct(private readonly HrEntry $current)
    {
        parent::__construct(self::MESSAGE);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => self::MESSAGE,
            'code' => 'stale',
            'hr_entry' => (new HrEntryResource($this->current))->toArray($request),
        ], Response::HTTP_CONFLICT);
    }
}
