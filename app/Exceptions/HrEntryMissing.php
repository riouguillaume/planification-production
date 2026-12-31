<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Entrée RH supprimée entre-temps par un autre utilisateur (section 21,
 * HR-6) : même usage que OperationMissing, à la liaison de la route ou à la
 * relecture sous verrou. Conflit métier normal, jamais consigné.
 */
class HrEntryMissing extends RuntimeException implements ShouldntReport
{
    public const MESSAGE = "Cette entrée RH n'existe plus.";

    public function __construct()
    {
        parent::__construct(self::MESSAGE);
    }

    public static function response(): JsonResponse
    {
        return response()->json(['message' => self::MESSAGE, 'code' => 'missing'], Response::HTTP_NOT_FOUND);
    }

    public function render(): JsonResponse
    {
        return self::response();
    }
}
