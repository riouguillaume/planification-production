<?php

namespace App\Exceptions;

use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refus, dans le paramétrage, d'une action réservée au compte lié à la
 * personne (ADR 0014) : son nom vient du compte, et elle ne se supprime pas
 * tant qu'elle est active. Refus métier normal, jamais journalisé.
 */
class LinkedPersonProtected extends RuntimeException implements ShouldntReport
{
    public static function rename(): self
    {
        return new self('Cette personne est liée à un compte : son nom se modifie dans la gestion des comptes.');
    }

    public static function delete(): self
    {
        return new self('Cette personne est liée à un compte actif : elle ne peut pas être supprimée.');
    }

    public static function merge(): self
    {
        return new self('Cette personne est liée à un compte : seule une fiche saisie à la main peut être fusionnée.');
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage(), 'code' => 'linked'], Response::HTTP_CONFLICT);
        }

        return redirect()->route('settings.people.index')->with('error', $this->getMessage());
    }
}
