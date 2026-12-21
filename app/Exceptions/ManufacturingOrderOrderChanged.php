<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Déplacement d'une ligne refusé parce que l'OF servant d'ancre a été
 * supprimé entre-temps (conception du lot C, § 2.3, choix par défaut) : le
 * client affiche le message et recharge la frise (§ 3.3).
 *
 * Conflit métier normal, pas une erreur de l'application : jamais consigné
 * dans les journaux techniques (ShouldntReport).
 */
class ManufacturingOrderOrderChanged extends RuntimeException implements ShouldntReport
{
    public const MESSAGE = 'La frise a changé : réessayez.';

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => self::MESSAGE, 'code' => 'order_changed'], Response::HTTP_CONFLICT);
    }
}
