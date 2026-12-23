<?php

namespace App\Enums;

use App\Support\HalfDay;

/**
 * Modes d'affichage de la frise (spécification 002, section 17). Chaque vue
 * découpe le temps en périodes qui se suivent sans se chevaucher : un jour,
 * une semaine du lundi au dimanche, un mois du 1er au dernier jour.
 */
enum PlanningView: string
{
    case Day = 'day';
    case Week = 'week';
    case Month = 'month';

    /**
     * Période [début, fin[ de la vue qui contient la demi-journée.
     *
     * @return array{int, int}
     */
    public function periodContaining(int $halfDay): array
    {
        $morning = $halfDay - HalfDay::slot($halfDay);
        $monday = HalfDay::weekStartOf($halfDay);
        $firstOfMonth = HalfDay::toDate($halfDay)->startOfMonth();

        return match ($this) {
            self::Day => [$morning, $morning + 2],
            self::Week => [$monday, $monday + HalfDay::PER_WEEK],
            self::Month => [HalfDay::fromDate($firstOfMonth), HalfDay::fromDate($firstOfMonth->addMonth())],
        };
    }
}
