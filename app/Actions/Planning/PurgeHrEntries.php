<?php

namespace App\Actions\Planning;

use App\Enums\AuditEvent;
use App\Models\HrEntry;
use App\Services\AuditLogger;
use App\Support\HalfDay;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Suppression définitive des entrées RH dont le dernier jour dépasse la durée
 * de conservation (section 21, LK12 ; RH-M1), config/hr.php.
 *
 * Une entrée terminée il y a exactement cette durée est conservée ; elle est
 * purgée le lendemain. Idempotent.
 */
class PurgeHrEntries
{
    /**
     * Borne technique : au-delà, une faute de frappe est plus probable qu'une
     * durée voulue.
     */
    private const MAX_MONTHS = 1200;

    public function __construct(private readonly AuditLogger $logger) {}

    /**
     * @return int nombre d'entrées supprimées
     */
    public function __invoke(): int
    {
        $months = self::retentionMonths();

        return DB::transaction(function () use ($months): int {
            $count = $this->expired()->delete();

            // Nombre total, sans personne ni période (LK8). Rien si rien n'est supprimé (QA14).
            if ($count > 0) {
                $this->logger->record(AuditEvent::HrEntriesPurged, null, null, [
                    'purged_entries' => $count,
                    'retention_months' => $months,
                ]);
            }

            return $count;
        }, attempts: 3);
    }

    /**
     * Entrées dont le dernier jour est antérieur à la date limite.
     *
     * @return Builder<HrEntry>
     */
    public function expired(): Builder
    {
        // Fin exclusive : une entrée finie la veille au soir s'arrête à cet index.
        $limit = HalfDay::fromDate(self::oldestKeptDay());

        return HrEntry::query()
            // Impliqué par la seconde condition ; permet d'utiliser l'index (start, end).
            ->where('start_half_day', '<', $limit)
            ->where('end_half_day', '<=', $limit);
    }

    /**
     * Dernier jour le plus ancien encore conservé, à l'heure de Paris.
     */
    public static function oldestKeptDay(): CarbonImmutable
    {
        return HalfDay::toDate(HalfDay::today())->subMonthsNoOverflow(self::retentionMonths());
    }

    /**
     * Durée configurée. Une valeur douteuse est refusée plutôt qu'interprétée :
     * « 0 » ou une valeur vide effacerait tout l'historique.
     */
    public static function retentionMonths(): int
    {
        $value = config('hr.entries_retention_months');

        $months = is_int($value) || is_string($value)
            ? filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => self::MAX_MONTHS]])
            : false;

        return $months !== false ? $months : throw new InvalidArgumentException(
            'HR_ENTRIES_RETENTION_MONTHS doit être un nombre entier de mois, de 1 à '.self::MAX_MONTHS.'.'
        );
    }
}
