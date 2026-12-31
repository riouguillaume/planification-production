<?php

namespace App\Services\Planning;

use App\Exceptions\HrEntryMissing;
use App\Exceptions\HrEntryStale;
use App\Http\Requests\Planning\HrEntryRules;
use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\Person;
use App\Support\HalfDay;
use Illuminate\Validation\ValidationException;

/**
 * Contrôles sous verrou communs aux écritures d'entrées RH (section 21, LK3,
 * LK4 ; ADR 0018). À appeler dans une transaction, toujours dans cet ordre :
 * personne, entrée, catégorie.
 *
 * Le verrou exclusif de la personne sérialise les écritures de ses entrées :
 * deux saisies simultanées ne peuvent pas se chevaucher.
 */
final class HrEntryGuard
{
    public static function lockPerson(int $personId): ?Person
    {
        return Person::query()->lockForUpdate()->find($personId);
    }

    /**
     * Entrée relue sous verrou : supprimée (404) ou version dépassée (409).
     */
    public static function lockEntry(HrEntry $entry, int $displayedVersion): HrEntry
    {
        $locked = HrEntry::query()->lockForUpdate()->find($entry->getKey()) ?? throw new HrEntryMissing;

        if ($locked->version !== $displayedVersion) {
            throw new HrEntryStale($locked);
        }

        return $locked;
    }

    /**
     * Une catégorie archivée n'est plus proposée. Verrou partagé : elle ne
     * peut être ni archivée ni supprimée avant la fin de la transaction.
     */
    public static function ensureCategoryAvailable(int $categoryId): void
    {
        $category = HrCategory::query()->sharedLock()->find($categoryId);

        if ($category === null || $category->isArchived()) {
            throw ValidationException::withMessages(['hr_category_id' => HrEntryRules::UNAVAILABLE_CATEGORY_MESSAGE]);
        }
    }

    /**
     * Refuse une période qui recoupe une autre entrée RH de la personne (LK4).
     */
    public static function ensureFree(int $personId, int $start, int $end, ?HrEntry $except = null): void
    {
        $conflict = HrEntry::query()
            ->where('person_id', $personId)
            ->overlapping($start, $end)
            ->when($except, fn ($query, HrEntry $entry) => $query->whereKeyNot($entry->getKey()))
            ->orderBy('start_half_day')
            // Lecture courante : une entrée validée pendant l'attente du verrou doit être vue.
            ->lockForUpdate()
            ->first();

        if ($conflict !== null) {
            throw ValidationException::withMessages(['start' => sprintf(
                'Cette personne a déjà une entrée RH %s : les entrées RH ne peuvent pas se chevaucher.',
                HalfDay::periodLabel($conflict->start_half_day, $conflict->end_half_day),
            )]);
        }
    }
}
