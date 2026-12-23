<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Demi-journées de la frise (spécification 002, E3 ; conception du lot C,
 * § 2.2).
 *
 * Une demi-journée est un entier : 0 pour le matin du lundi 3 janvier 2000,
 * puis 2 × (jours écoulés depuis cette date) + créneau (0 matin,
 * 1 après-midi). Les index négatifs sont admis (navigation sans borne, QC3).
 *
 * Aucune heure ni aucun fuseau n'interviennent dans la conversion : les
 * dates sont manipulées en UTC à minuit, ce qui rend les changements d'heure
 * sans effet (C-6). Seule la date du jour dépend d'un fuseau, celui
 * d'affichage (APP_DISPLAY_TIMEZONE, heure de Paris, C-4).
 *
 * L'origine étant un lundi, un index est un lundi matin si et seulement si
 * il est multiple de 14. La même convention est implémentée côté client
 * dans resources/js/planning/time.js.
 */
final class HalfDay
{
    /**
     * Date de l'index 0 (un lundi), au matin.
     */
    public const ORIGIN = '2000-01-03';

    public const MORNING = 0;

    public const AFTERNOON = 1;

    /**
     * Nombre de demi-journées d'une semaine.
     */
    public const PER_WEEK = 14;

    /**
     * Index de la demi-journée d'une date (sans tenir compte de son heure
     * ni de son fuseau : seule la date calendaire compte).
     */
    public static function fromDate(DateTimeInterface|string $date, int $slot = self::MORNING): int
    {
        if ($slot !== self::MORNING && $slot !== self::AFTERNOON) {
            throw new InvalidArgumentException('Créneau invalide : 0 (matin) ou 1 (après-midi).');
        }

        $day = self::calendarDate($date);
        $days = (int) self::origin()->diffInDays($day, false);

        return 2 * $days + $slot;
    }

    /**
     * Date calendaire (UTC, minuit) de la demi-journée.
     */
    public static function toDate(int $index): CarbonImmutable
    {
        return self::origin()->addDays(intdiv($index - self::slot($index), 2));
    }

    /**
     * Créneau de la demi-journée : 0 matin, 1 après-midi (index négatifs
     * compris).
     */
    public static function slot(int $index): int
    {
        return (($index % 2) + 2) % 2;
    }

    /**
     * Index du matin du jour courant, à l'heure d'affichage (Paris).
     */
    public static function today(): int
    {
        return self::fromDate(now(config('app.display_timezone'))->toDateString());
    }

    /**
     * Index du lundi matin de la semaine courante, à l'heure d'affichage
     * (données de démonstration et de test).
     */
    public static function currentWeekStart(): int
    {
        return self::weekStartOf(self::today());
    }

    /**
     * Index du lundi matin de la semaine contenant la demi-journée.
     */
    public static function weekStartOf(int $index): int
    {
        return $index - ((($index % self::PER_WEEK) + self::PER_WEEK) % self::PER_WEEK);
    }

    /**
     * Libellé lisible d'une demi-journée (journal, LD9) :
     * « lun. 21 déc. 2026 matin ».
     */
    public static function label(int $index): string
    {
        $date = self::toDate($index)->locale('fr')->isoFormat('ddd D MMM YYYY');

        return $date.' '.(self::slot($index) === self::MORNING ? 'matin' : 'après-midi');
    }

    /**
     * Libellé lisible de l'intervalle [start, end[ (end exclusif) :
     * « du lun. 21 déc. 2026 matin au mar. 22 déc. 2026 après-midi », ou
     * « le lun. 21 déc. 2026 matin » pour une seule demi-journée.
     */
    public static function periodLabel(int $start, int $end): string
    {
        if ($end - $start <= 1) {
            return 'le '.self::label($start);
        }

        return 'du '.self::label($start).' au '.self::label($end - 1);
    }

    private static function origin(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::ORIGIN, 'UTC')->startOfDay();
    }

    private static function calendarDate(DateTimeInterface|string $date): CarbonImmutable
    {
        $dateString = $date instanceof DateTimeInterface ? $date->format('Y-m-d') : $date;

        return CarbonImmutable::createFromFormat('!Y-m-d', $dateString, 'UTC')
            ?: throw new InvalidArgumentException("Date invalide : {$dateString}.");
    }
}
