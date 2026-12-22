<?php

namespace App\Exceptions;

use App\Http\Resources\OperationResource;
use App\Models\Operation;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opération modifiée par un autre utilisateur depuis son affichage (G8,
 * E14 octies, LD8, D-10) : la version envoyée n'est plus la version
 * enregistrée. L'action est refusée et la réponse porte l'opération
 * actuelle, que la fenêtre « Opération » affiche à côté de la saisie
 * conservée (conception des lots D et E, § 3).
 *
 * Conflit métier normal, pas une erreur de l'application : jamais consigné
 * dans les journaux techniques (ShouldntReport).
 */
class OperationStale extends RuntimeException implements ShouldntReport
{
    public const MESSAGE = 'Cette opération a été modifiée par un autre utilisateur.';

    /**
     * @param  Operation  $current  opération telle qu'elle est enregistrée
     */
    public function __construct(private readonly Operation $current)
    {
        parent::__construct(self::MESSAGE);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => self::MESSAGE,
            'code' => 'stale',
            'operation' => (new OperationResource($this->current))->toArray($request),
        ], Response::HTTP_CONFLICT, options: JsonResponse::DEFAULT_ENCODING_OPTIONS);
    }
}
