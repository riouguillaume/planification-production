<?php

namespace Tests\Feature\Maintenance;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\HrEntry;
use App\Support\HalfDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Artisan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Purge des entrées RH anciennes (spécification 002, LK12, HR-16 ; RH-M1).
 */
class PurgeHrEntriesTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // 1er juillet à Paris, encore le 30 juin en UTC : la limite suit Paris.
        $this->travelTo('2026-06-30 22:30:00');
        // Indépendant du .env du poste.
        config(['hr.entries_retention_months' => 18]);
    }

    public function test_the_default_retention_is_18_months(): void
    {
        $name = 'HR_ENTRIES_RETENTION_MONTHS';
        $repository = Env::getRepository();
        $previous = $repository->get($name);
        $repository->clear($name);

        try {
            $this->assertSame(18, (require config_path('hr.php'))['entries_retention_months']);
        } finally {
            if ($previous !== null) {
                $repository->set($name, $previous);
            }
        }
    }

    /**
     * Limite au 1er janvier 2025 : dernier jour la veille, purgé ; le jour
     * même (18 mois exactement), conservé, matin seul compris.
     */
    public function test_hr16_only_entries_ended_before_the_limit_are_purged(): void
    {
        $limit = HalfDay::fromDate('2025-01-01');
        $veryOld = $this->entry($limit - 400, $limit - 390);
        $dayBefore = $this->entry($limit - 4, $limit);
        $sameDayMorning = $this->entry($limit, $limit + 1);
        // Commencée avant la limite, terminée le jour même.
        $straddling = $this->entry($limit - 40, $limit + 2);
        $current = $this->entry(HalfDay::today(), HalfDay::today() + 2);

        $this->artisan('app:purge-hr-entries')
            ->expectsOutputToContain('Conservation : 18 mois. Entrées RH terminées avant le 01/01/2025.')
            ->expectsOutputToContain('Entrées RH supprimées : 2.')
            ->assertSuccessful();

        $this->assertModelMissing($veryOld);
        $this->assertModelMissing($dayBefore);
        foreach ([$sameDayMorning, $straddling, $current] as $kept) {
            $this->assertModelExists($kept);
        }

        $this->artisan('app:purge-hr-entries')->expectsOutputToContain('Entrées RH supprimées : 0.')->assertSuccessful();
    }

    /**
     * Le 31 août 2026 moins 18 mois donne le 28 février 2025, pas le 3 mars.
     */
    public function test_hr16_the_limit_never_overflows_a_short_month(): void
    {
        $this->travelTo('2026-08-31 10:00:00');
        $limit = HalfDay::fromDate('2025-02-28');
        $purged = $this->entry($limit - 2, $limit);
        $kept = $this->entry($limit, $limit + 2);

        $this->artisan('app:purge-hr-entries')->assertSuccessful();

        $this->assertModelMissing($purged);
        $this->assertModelExists($kept);
    }

    public function test_hr16_the_retention_is_configurable(): void
    {
        // Valeur texte, comme lue dans .env.
        config(['hr.entries_retention_months' => '6']);
        $limit = HalfDay::fromDate('2026-01-01');
        $purged = $this->entry($limit - 2, $limit);
        $kept = $this->entry($limit, $limit + 2);

        $this->artisan('app:purge-hr-entries')->assertSuccessful();

        $this->assertModelMissing($purged);
        $this->assertModelExists($kept);
    }

    public function test_hr16_dry_run_lists_without_deleting_nor_naming_anyone(): void
    {
        $limit = HalfDay::fromDate('2025-01-01');
        $old = $this->entry($limit - 2, $limit);
        $recent = $this->entry($limit, $limit + 2);

        $this->assertSame(0, Artisan::call('app:purge-hr-entries', ['--dry-run' => true]));
        $output = Artisan::output();

        $this->assertStringContainsString(HalfDay::periodLabel($old->start_half_day, $old->end_half_day), $output);
        $this->assertStringNotContainsString(HalfDay::periodLabel($recent->start_half_day, $recent->end_half_day), $output);
        $this->assertStringContainsString('Simulation : 1 entrée(s) RH à supprimer, aucune supprimée.', $output);
        $this->assertStringNotContainsString($old->person->last_name, $output);
        $this->assertStringNotContainsString($old->category->name, $output);
        $this->assertModelExists($old);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    #[DataProvider('invalidRetentions')]
    public function test_hr16_an_invalid_retention_deletes_nothing(mixed $value): void
    {
        config(['hr.entries_retention_months' => $value]);
        $old = $this->entry(0, 2);

        $this->artisan('app:purge-hr-entries')->expectsOutputToContain('Aucune entrée supprimée.')->assertFailed();
        $this->artisan('app:purge-hr-entries', ['--dry-run' => true])->assertFailed();

        $this->assertModelExists($old);
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function invalidRetentions(): array
    {
        return [
            'vide' => [''], 'absente' => [null], 'zéro' => ['0'], 'négative' => [-18], 'décimale' => ['1.5'],
            'texte' => ['18 mois'], 'booléen' => [true], 'démesurée' => ['99999'],
        ];
    }

    /**
     * LK8 : un nombre total et la durée, ni personne, ni catégorie, ni période ;
     * rien si rien n'est supprimé.
     */
    public function test_hr16_the_purge_is_journaled_without_naming_anyone(): void
    {
        $this->artisan('app:purge-hr-entries')->assertSuccessful();
        $this->assertDatabaseCount('audit_logs', 0);

        $this->entry(0, 2);
        $this->entry(4, 6);
        $this->artisan('app:purge-hr-entries')->assertSuccessful();

        $log = AuditLog::query()->sole();
        $this->assertSame(AuditEvent::HrEntriesPurged, $log->event);
        $this->assertNull($log->actor_id);
        $this->assertEquals(['purged_entries' => 2, 'retention_months' => 18], $log->metadata);

        $this->actingAs($this->accountWithRole(Role::SuperAdmin))->get(route('admin.audit-log.index'))->assertOk()
            ->assertSee('Entrées RH anciennes purgées')
            ->assertSee('Entrées RH supprimées')
            ->assertSee('Conservation (mois)');
    }

    private function entry(int $start, int $end): HrEntry
    {
        return HrEntry::factory()->between($start, $end)->create();
    }
}
