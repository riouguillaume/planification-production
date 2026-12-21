<?php

namespace Tests\Unit;

use App\Support\HalfDay;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Index de demi-journées (conception du lot C, § 2.2). Les mêmes exemples
 * servent au module client resources/js/planning/time.js.
 */
class HalfDayTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        CarbonImmutable::setTestNow();

        parent::tearDown();
    }

    /**
     * @return array<string, array{string, int, int}>
     */
    public static function examples(): array
    {
        return [
            'origine, matin' => ['2000-01-03', 0, 0],
            'origine, après-midi' => ['2000-01-03', 1, 1],
            'veille de l\'origine' => ['2000-01-02', 0, -2],
            'veille de l\'origine, après-midi' => ['2000-01-02', 1, -1],
            'lundi 4 janvier 2027' => ['2027-01-04', 0, 19726],
            'dimanche 7 février 2027, après-midi' => ['2027-02-07', 1, 19795],
            'avant le changement d\'heure de mars' => ['2027-03-27', 0, 19890],
            'jour du changement d\'heure de mars' => ['2027-03-28', 0, 19892],
            'lendemain du changement d\'heure de mars' => ['2027-03-29', 0, 19894],
            'jour du changement d\'heure d\'octobre' => ['2027-10-31', 0, 20326],
            'lendemain du changement d\'heure d\'octobre' => ['2027-11-01', 0, 20328],
            'année bissextile' => ['2028-02-29', 1, 20569],
            'bien avant l\'origine' => ['1990-06-15', 1, -6977],
        ];
    }

    #[DataProvider('examples')]
    public function test_converts_date_and_slot_to_index_and_back(string $date, int $slot, int $index): void
    {
        $this->assertSame($index, HalfDay::fromDate($date, $slot));
        $this->assertSame($date, HalfDay::toDate($index)->toDateString());
        $this->assertSame($slot, HalfDay::slot($index));
    }

    public function test_ignores_the_time_and_timezone_of_a_date_object(): void
    {
        $lateEvening = CarbonImmutable::parse('2027-03-28 23:59:00', 'Europe/Paris');

        $this->assertSame(19892, HalfDay::fromDate($lateEvening));
        $this->assertSame(19893, HalfDay::fromDate($lateEvening, HalfDay::AFTERNOON));
    }

    public function test_rejects_an_unknown_slot(): void
    {
        $this->expectException(InvalidArgumentException::class);

        HalfDay::fromDate('2027-01-04', 2);
    }

    public function test_week_start_is_the_monday_morning_of_the_week(): void
    {
        $this->assertSame(19726, HalfDay::weekStartOf(19726));
        $this->assertSame(19726, HalfDay::weekStartOf(19739));
        $this->assertSame(19740, HalfDay::weekStartOf(19740));
        $this->assertSame(-14, HalfDay::weekStartOf(-1));
        $this->assertSame(-14, HalfDay::weekStartOf(-14));
        $this->assertSame(0, HalfDay::weekStartOf(13));
    }

    /**
     * C-4 : le lundi 4 janvier 2027 à 0 h 30, heure de Paris (dimanche
     * 3 janvier 23 h 30 UTC), le jour courant est le lundi 4 janvier.
     */
    public function test_today_and_current_week_use_the_paris_date(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-03 23:30:00', 'UTC'));

        $this->assertSame(19726, HalfDay::today());
        $this->assertSame(19726, HalfDay::currentWeekStart());
    }

    public function test_current_week_starts_on_the_previous_monday(): void
    {
        // Dimanche 7 février 2027, 22 h à Paris.
        $this->travelTo(CarbonImmutable::parse('2027-02-07 21:00:00', 'UTC'));

        $this->assertSame(19794, HalfDay::today());
        $this->assertSame(19782, HalfDay::currentWeekStart());
    }

    /**
     * LD9 : libellés lisibles du journal, en français, end exclusif.
     */
    public function test_labels_a_half_day_and_a_period_in_french(): void
    {
        $this->assertSame('lun. 4 janv. 2027 matin', HalfDay::label(19726));
        $this->assertSame('sam. 9 janv. 2027 après-midi', HalfDay::label(19737));
        $this->assertSame('le lun. 4 janv. 2027 matin', HalfDay::periodLabel(19726, 19727));
        $this->assertSame(
            'du lun. 21 déc. 2026 matin au mar. 22 déc. 2026 après-midi',
            HalfDay::periodLabel(HalfDay::fromDate('2026-12-21'), HalfDay::fromDate('2026-12-23')),
        );
        $this->assertSame('le dim. 2 janv. 2000 après-midi', HalfDay::periodLabel(-1, 0));
    }
}
