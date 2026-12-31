<?php

namespace App\Support;

/**
 * Ce qu'une personne a au planning, en toutes lettres : « 2 opérations »,
 * « 1 entrée RH », « 2 opérations et 1 entrée RH ». Les entrées RH ne sont
 * citées que s'il y en a.
 */
final class PlanningCount
{
    public static function label(int $operations, int $hrEntries): string
    {
        return implode(' et ', array_filter([
            $operations > 0 || $hrEntries === 0 ? self::count($operations, 'opération', 'opérations') : null,
            $hrEntries > 0 ? self::count($hrEntries, 'entrée RH', 'entrées RH') : null,
        ]));
    }

    /** Accord d'un participe avec le libellé : « réaffectée » ou « réaffectées ». */
    public static function agree(int $operations, int $hrEntries, string $participle): string
    {
        return $operations + $hrEntries > 1 ? "{$participle}s" : $participle;
    }

    private static function count(int $number, string $one, string $many): string
    {
        return $number.' '.($number > 1 ? $many : $one);
    }
}
