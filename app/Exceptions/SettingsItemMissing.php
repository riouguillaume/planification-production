<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Élément du paramétrage (type d'opération, personne, machine) supprimé
 * entre-temps par un autre utilisateur (QA9) : la modification, la
 * suppression ou le rétablissement est refusé et la liste est rechargée
 * avec un message.
 *
 * Deux moments possibles, une seule réponse : à la liaison de la route
 * (voir missingResponse(), utilisé par ->missing() dans routes/web.php) ou
 * à la relecture sous verrou dans l'action métier (exception levée).
 *
 * Conflit métier normal entre deux utilisateurs, pas une erreur de
 * l'application : jamais consigné dans les journaux techniques
 * (ShouldntReport ; une méthode report() renvoyant false provoquerait au
 * contraire la journalisation par défaut).
 */
class SettingsItemMissing extends RuntimeException implements ShouldntReport
{
    public const MESSAGE = "Cet élément n'existe plus : il a été supprimé par un autre utilisateur.";

    /**
     * @param  string  $indexRoute  nom de la route de la liste à recharger
     */
    public function __construct(private readonly string $indexRoute)
    {
        parent::__construct(self::MESSAGE);
    }

    public static function missingResponse(Request $request, string $indexRoute): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => self::MESSAGE], Response::HTTP_NOT_FOUND);
        }

        return redirect()->route($indexRoute)->with('error', self::MESSAGE);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        return self::missingResponse($request, $this->indexRoute);
    }
}
