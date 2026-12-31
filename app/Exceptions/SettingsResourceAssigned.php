<?php

namespace App\Exceptions;

use App\Support\PlanningCount;
use Illuminate\Contracts\Debug\ShouldntReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Suppression refusée d'une personne ou d'une machine affectée à au moins
 * une opération, quel que soit l'état de l'OF (E14 septies, G3, LE5, A-22,
 * E-7), ou d'une personne qui a une entrée RH (LK7) : rien n'est supprimé, la liste est rechargée avec un message qui
 * indique le nombre d'opérations.
 *
 * Refus métier normal, pas une erreur de l'application : jamais consigné
 * dans les journaux techniques (ShouldntReport), ni dans le journal
 * d'audit (tentative refusée, comme au lot A).
 */
class SettingsResourceAssigned extends RuntimeException implements ShouldntReport
{
    /**
     * @param  string  $indexRoute  nom de la route de la liste à recharger
     */
    private function __construct(string $message, private readonly string $indexRoute)
    {
        parent::__construct($message);
    }

    public static function person(int $operations, int $hrEntries): self
    {
        $reasons = array_filter([
            $operations > 0 ? 'est affectée à '.PlanningCount::label($operations, 0) : null,
            $hrEntries > 0 ? 'a '.PlanningCount::label(0, $hrEntries) : null,
        ]);

        return new self(
            'Cette personne '.implode(' et ', $reasons).' : elle ne peut pas être supprimée.',
            'settings.people.index',
        );
    }

    public static function machine(int $operations): self
    {
        return new self(
            'Cette machine est affectée à '.PlanningCount::label($operations, 0)
            .' : elle ne peut pas être supprimée.',
            'settings.machines.index',
        );
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $this->getMessage(), 'code' => 'assigned'], Response::HTTP_CONFLICT);
        }

        return redirect()->route($this->indexRoute)->with('error', $this->getMessage());
    }
}
