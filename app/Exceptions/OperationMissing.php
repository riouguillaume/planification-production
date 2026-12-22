<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Opération supprimée entre-temps par un autre utilisateur (LD8, D-10) :
 * l'action est refusée, le client recharge la frise (conception des lots D
 * et E, § 3).
 *
 * Deux moments possibles, une seule réponse : à la liaison de la route
 * (response(), utilisé par ->missing() dans routes/web.php) ou à la
 * relecture sous verrou dans l'action métier (exception levée).
 *
 * Conflit métier normal, pas une erreur de l'application : jamais consigné
 * dans les journaux techniques (ShouldntReport).
 */
class OperationMissing extends RuntimeException implements ShouldntReport
{
    public const MESSAGE = "Cette opération n'existe plus.";

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }

    /**
     * Routes des opérations : toujours en JSON (le client est la frise).
     */
    public static function response(): JsonResponse
    {
        return response()->json(['message' => self::MESSAGE, 'code' => 'missing'], Response::HTTP_NOT_FOUND);
    }

    public function render(): JsonResponse
    {
        return self::response();
    }
}
