<?php

namespace App\Exceptions;

use App\Http\Resources\ManufacturingOrderResource;
use App\Models\ManufacturingOrder;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * OF modifié par un autre utilisateur depuis son affichage (G8, QC25, LC8,
 * C-26) : la version envoyée n'est plus la version enregistrée. L'action est
 * refusée et la réponse porte l'OF actuel, que le client affiche à côté de
 * la saisie conservée (conception du lot C, § 2.4 et § 3.3).
 *
 * Conflit métier normal, pas une erreur de l'application : jamais consigné
 * dans les journaux techniques (ShouldntReport).
 */
class ManufacturingOrderStale extends RuntimeException implements ShouldntReport
{
    public const MESSAGE = 'Cet OF a été modifié par un autre utilisateur depuis son affichage. Ses nouvelles valeurs ont été rechargées : vérifiez-les avant de recommencer.';

    /**
     * @param  ManufacturingOrder  $current  OF tel qu'il est enregistré
     */
    public function __construct(private readonly ManufacturingOrder $current)
    {
        parent::__construct(self::MESSAGE);
    }

    public function render(Request $request): JsonResponse
    {
        return response()->json([
            'message' => self::MESSAGE,
            'code' => 'stale',
            'manufacturing_order' => (new ManufacturingOrderResource($this->current))->toArray($request),
        ], Response::HTTP_CONFLICT);
    }
}
