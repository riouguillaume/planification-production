<?php

namespace Tests\Feature\Planning;

use App\Actions\Planning\UpdateHrEntry;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Exceptions\HrEntryMissing;
use App\Exceptions\HrEntryStale;
use App\Http\Requests\Planning\HrEntryRules;
use App\Http\Requests\Planning\OperationPeriodRules;
use App\Models\AuditLog;
use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\Person;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Support\HalfDay;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Entrées de planning RH (spécification 002, section 21) : critères HR-2,
 * HR-4 à HR-7 et HR-10, côté serveur.
 */
class HrEntryTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /** Lundi 1er février 2027, matin. */
    private const MONDAY = 19782;

    private Person $person;

    private HrCategory $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->person = Person::factory()->create(['last_name' => 'Zyxwv', 'first_name' => 'Alba']);
        $this->category = HrCategory::factory()->create(['name' => 'Absence']);
        $this->actingAs($this->accountWithRole(Role::User));
    }

    private function entry(int $start, int $end, ?Person $person = null): HrEntry
    {
        return HrEntry::factory()->for($person ?? $this->person)->for($this->category, 'category')
            ->between(self::MONDAY + $start, self::MONDAY + $end)->create()->refresh();
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function data(array $changes = []): array
    {
        return [
            'person_id' => $this->person->id,
            'hr_category_id' => $this->category->id,
            'start' => self::MONDAY,
            'end' => self::MONDAY + 4,
            ...$changes,
        ];
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function roles(): array
    {
        return [
            'super administrateur' => [Role::SuperAdmin],
            'administrateur' => [Role::Admin],
            'utilisateur' => [Role::User],
        ];
    }

    #[DataProvider('roles')]
    public function test_hr2_every_role_creates_updates_and_deletes_an_entry(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));

        $id = $this->postJson(route('planning.hr-entries.store'), $this->data())->assertCreated()->json('hr_entry.id');
        $this->assertSame(
            ['id' => $id, 'person_id' => $this->person->id, 'hr_category_id' => $this->category->id, 'start' => self::MONDAY, 'end' => self::MONDAY + 4, 'version' => 1],
            $this->getJson(route('planning.window', ['start' => self::MONDAY]))->json('hr_entries.0'),
        );

        $formation = HrCategory::factory()->create();
        $this->putJson(route('planning.hr-entries.update', $id), $this->data(['hr_category_id' => $formation->id, 'end' => self::MONDAY + 6, 'version' => 1]))
            ->assertOk()
            ->assertJson(['hr_entry' => ['hr_category_id' => $formation->id, 'end' => self::MONDAY + 6, 'version' => 2]]);

        $this->deleteJson(route('planning.hr-entries.destroy', $id), ['version' => 2])->assertOk()->assertJson(['deleted' => true]);
        $this->assertDatabaseCount('hr_entries', 0);
    }

    /** HR-2 : visiteur 401, compte sans double authentification 403, sans effet. */
    public function test_hr2_guest_and_account_without_totp_are_refused(): void
    {
        $entry = $this->entry(0, 2);
        $requests = [
            ['POST', route('planning.hr-entries.store')],
            ['PUT', route('planning.hr-entries.update', $entry)],
            ['DELETE', route('planning.hr-entries.destroy', $entry)],
        ];
        $data = $this->data(['start' => self::MONDAY + 4, 'end' => self::MONDAY + 6, 'version' => 1]);

        foreach ($requests as [$method, $uri]) {
            $this->actingAs(User::factory()->state(['role' => Role::User])->create())
                ->json($method, $uri, $data)->assertForbidden();
        }

        $this->app['auth']->logout();

        foreach ($requests as [$method, $uri]) {
            $this->json($method, $uri, $data)->assertUnauthorized();
        }

        $this->assertSame([self::MONDAY, 1], [HrEntry::query()->sole()->start_half_day, HrEntry::query()->sole()->version]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a_write_without_csrf_token_is_refused(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        $entry = $this->entry(8, 10);

        $this->postJson(route('planning.hr-entries.store'), $this->data())->assertStatus(419);
        $this->putJson(route('planning.hr-entries.update', $entry), $this->data(['version' => 1]))->assertStatus(419);
        $this->deleteJson(route('planning.hr-entries.destroy', $entry), ['version' => 1])->assertStatus(419);

        $this->assertSame(1, HrEntry::query()->sole()->version);
    }

    public function test_writes_are_limited_per_user(): void
    {
        for ($i = 0; $i < AppServiceProvider::PLANNING_HR_WRITES_PER_MINUTE; $i++) {
            $this->postJson(route('planning.hr-entries.store'), [])->assertUnprocessable();
        }
        $this->postJson(route('planning.hr-entries.store'), $this->data())->assertTooManyRequests();

        // Compteur propre à l'utilisateur.
        $this->actingAs($this->accountWithRole(Role::User))
            ->postJson(route('planning.hr-entries.store'), $this->data())->assertCreated();
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidPeriods(): array
    {
        return [
            'fin égale au début' => [['end' => self::MONDAY], 'end', OperationPeriodRules::END_BEFORE_START_MESSAGE],
            'fin avant le début' => [['end' => self::MONDAY - 3], 'end', OperationPeriodRules::END_BEFORE_START_MESSAGE],
            'plus de 730 demi-journées' => [['end' => self::MONDAY + 731], 'end', HrEntryRules::TOO_LONG_MESSAGE],
            'début absent' => [['start' => null], 'start', 'Le champ début est obligatoire.'],
            'catégorie absente' => [['hr_category_id' => null], 'hr_category_id', 'Le champ catégorie est obligatoire.'],
        ];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('invalidPeriods')]
    public function test_hr4_invalid_input_is_refused(array $changes, string $field, string $message): void
    {
        $entry = $this->entry(20, 22);

        $this->postJson(route('planning.hr-entries.store'), $this->data($changes))
            ->assertUnprocessable()->assertJsonPath("errors.{$field}.0", $message);
        $this->putJson(route('planning.hr-entries.update', $entry), $this->data([...$changes, 'version' => 1]))
            ->assertUnprocessable()->assertJsonPath("errors.{$field}.0", $message);

        $this->assertSame(1, $entry->fresh()->version);
        $this->postJson(route('planning.hr-entries.store'), $this->data(['end' => self::MONDAY + 18]))->assertCreated();
    }

    public function test_hr4_an_archived_category_or_an_unavailable_person_is_refused(): void
    {
        $archived = HrCategory::factory()->archived()->create();
        $inactive = Person::factory()->linkedTo(User::factory()->deactivated()->create())->create();

        foreach ([$archived->id, 999999] as $id) {
            $this->postJson(route('planning.hr-entries.store'), $this->data(['hr_category_id' => $id]))
                ->assertUnprocessable()->assertJsonPath('errors.hr_category_id.0', HrEntryRules::UNAVAILABLE_CATEGORY_MESSAGE);
        }
        foreach ([$inactive->id, 999999] as $id) {
            $this->postJson(route('planning.hr-entries.store'), $this->data(['person_id' => $id]))
                ->assertUnprocessable()->assertJsonPath('errors.person_id.0', HrEntryRules::UNAVAILABLE_PERSON_MESSAGE);
        }

        $this->assertDatabaseCount('hr_entries', 0);
    }

    /** Archivée ou inactive depuis : l'entrée existante reste modifiable. */
    public function test_an_entry_survives_the_archiving_of_its_category_and_the_deactivation_of_its_person(): void
    {
        $inactive = Person::factory()->linkedTo(User::factory()->deactivated()->create())->create();
        $entry = $this->entry(0, 2, $inactive);
        $this->category->forceFill(['archived_at' => now()])->save();
        $other = HrCategory::factory()->archived()->create();

        $this->putJson(route('planning.hr-entries.update', $entry), $this->data(['version' => 1]))->assertOk();
        $this->putJson(route('planning.hr-entries.update', $entry), $this->data(['hr_category_id' => $other->id, 'version' => 2]))
            ->assertUnprocessable()->assertJsonValidationErrorFor('hr_category_id');

        $window = $this->getJson(route('planning.window', ['start' => self::MONDAY]))->json();
        $this->assertSame([$this->category->id], array_column($window['hr_categories'], 'id'));
        $this->assertTrue($window['hr_categories'][0]['archived']);
        $this->assertEqualsCanonicalizing([$this->person->id, $inactive->id], array_column($window['people'], 'id'));
        // Hors de la période, une personne inactive n'est plus listée (LR5).
        $this->assertSame([$this->person->id], array_column($this->getJson(route('planning.window', ['start' => self::MONDAY + 200]))->json('people'), 'id'));
    }

    public function test_hr5_overlapping_entries_of_a_person_are_refused(): void
    {
        $entry = $this->entry(4, 8);
        $message = 'Cette personne a déjà une entrée RH '.HalfDay::periodLabel(self::MONDAY + 4, self::MONDAY + 8)
            .' : les entrées RH ne peuvent pas se chevaucher.';

        foreach ([[0, 5], [7, 9], [5, 6], [0, 20], [4, 8]] as [$start, $end]) {
            $this->postJson(route('planning.hr-entries.store'), $this->data(['start' => self::MONDAY + $start, 'end' => self::MONDAY + $end]))
                ->assertUnprocessable()->assertJsonPath('errors.start.0', $message);
        }

        // Contiguës avant et après, autre personne : acceptées.
        $this->postJson(route('planning.hr-entries.store'), $this->data(['end' => self::MONDAY + 4]))->assertCreated();
        $after = $this->postJson(route('planning.hr-entries.store'), $this->data(['start' => self::MONDAY + 8, 'end' => self::MONDAY + 9]))
            ->assertCreated()->json('hr_entry.id');
        $this->postJson(route('planning.hr-entries.store'), $this->data(['person_id' => Person::factory()->create()->id, 'start' => self::MONDAY + 5]))
            ->assertUnprocessable();
        $this->postJson(route('planning.hr-entries.store'), $this->data(['person_id' => Person::factory()->create()->id, 'end' => self::MONDAY + 9]))
            ->assertCreated();

        // À la modification, l'entrée ne se gêne pas elle-même.
        $this->putJson(route('planning.hr-entries.update', $entry), $this->data(['start' => self::MONDAY + 5, 'end' => self::MONDAY + 8, 'version' => 1]))->assertOk();
        $this->putJson(route('planning.hr-entries.update', $after), $this->data(['start' => self::MONDAY + 7, 'end' => self::MONDAY + 9, 'version' => 1]))
            ->assertUnprocessable()->assertJsonValidationErrorFor('start');
    }

    /** HR-5 : le verrou de la personne précède le contrôle de chevauchement. */
    public function test_hr5_the_person_is_locked_before_the_overlap_is_checked(): void
    {
        $entry = $this->entry(20, 22);
        DB::enableQueryLog();

        foreach ([
            fn () => $this->postJson(route('planning.hr-entries.store'), $this->data())->assertCreated(),
            fn () => $this->putJson(route('planning.hr-entries.update', $entry), $this->data(['start' => self::MONDAY + 30, 'end' => self::MONDAY + 32, 'version' => 1]))->assertOk(),
        ] as $write) {
            DB::flushQueryLog();
            $write();
            $queries = array_column(DB::getQueryLog(), 'query');

            $lock = array_find_key($queries, fn (string $sql): bool => str_contains($sql, '`people`') && str_ends_with($sql, 'for update'));
            $check = array_find_key($queries, fn (string $sql): bool => str_contains($sql, 'from `hr_entries`') && str_ends_with($sql, 'for update'));
            $this->assertNotNull($lock);
            $this->assertGreaterThan($lock, $check);
        }
    }

    public function test_hr6_an_entry_changed_or_deleted_meanwhile_is_not_overwritten(): void
    {
        $entry = $this->entry(0, 2);
        $this->putJson(route('planning.hr-entries.update', $entry), $this->data(['version' => 1]))->assertOk();

        $this->putJson(route('planning.hr-entries.update', $entry), $this->data(['end' => self::MONDAY + 8, 'version' => 1]))
            ->assertConflict()
            ->assertJson(['message' => HrEntryStale::MESSAGE, 'code' => 'stale', 'hr_entry' => ['end' => self::MONDAY + 4, 'version' => 2]]);
        $this->deleteJson(route('planning.hr-entries.destroy', $entry), ['version' => 1])->assertConflict();
        $this->assertModelExists($entry);

        // Supprimée avant la liaison de la route, puis juste après.
        $entry->fresh()->delete();
        $missing = ['message' => HrEntryMissing::MESSAGE, 'code' => 'missing'];
        $this->putJson(route('planning.hr-entries.update', $entry->id), $this->data(['version' => 2]))->assertNotFound()->assertJson($missing);
        $this->deleteJson(route('planning.hr-entries.destroy', $entry->id), ['version' => 2])->assertNotFound()->assertJson($missing);

        $this->expectException(HrEntryMissing::class);
        app(UpdateHrEntry::class)($entry, $this->category->id, self::MONDAY, self::MONDAY + 2, 2, auth()->user());
    }

    /** HR-7 : la bascule des OF terminés ne filtre que les opérations. */
    public function test_hr7_the_window_always_contains_the_entries(): void
    {
        $this->entry(0, 2);
        $this->entry(200, 202);
        Operation::factory()->for(ManufacturingOrder::factory()->completed())->between(self::MONDAY, self::MONDAY + 2)->create();

        foreach ([0, 1] as $completed) {
            $window = $this->getJson(route('planning.window', ['start' => self::MONDAY, 'completed' => $completed]))->assertOk()->json();
            $this->assertCount(1, $window['hr_entries']);
            $this->assertCount($completed, $window['operations']);
            $this->assertSame('Absence', $window['hr_categories'][0]['name']);
        }
    }

    /** HR-10 : ni la personne, ni la catégorie, ni l'identifiant de l'entrée. */
    public function test_hr10_only_the_period_is_logged(): void
    {
        $id = $this->postJson(route('planning.hr-entries.store'), $this->data())->json('hr_entry.id');
        $other = HrCategory::factory()->create(['name' => 'Formation']);
        $url = route('planning.hr-entries.update', $id);
        $this->putJson($url, $this->data(['end' => self::MONDAY + 2, 'version' => 1]))->assertOk();
        $this->putJson($url, $this->data(['end' => self::MONDAY + 2, 'hr_category_id' => $other->id, 'version' => 2]))->assertOk();
        // Sans changement : ni version, ni journal.
        $this->putJson($url, $this->data(['end' => self::MONDAY + 2, 'hr_category_id' => $other->id, 'version' => 3]))
            ->assertOk()->assertJsonPath('hr_entry.version', 3);
        $this->deleteJson(route('planning.hr-entries.destroy', $id), ['version' => 3])->assertOk();

        $long = HalfDay::periodLabel(self::MONDAY, self::MONDAY + 4);
        $short = HalfDay::periodLabel(self::MONDAY, self::MONDAY + 2);
        $this->assertSame([
            [AuditEvent::HrEntryCreated, ['period' => $long]],
            [AuditEvent::HrEntryUpdated, ['new_period' => $short, 'old_period' => $long]],
            [AuditEvent::HrEntryUpdated, ['period' => $short, 'category' => 'changed']],
            [AuditEvent::HrEntryDeleted, ['period' => $short]],
        ], AuditLog::query()->orderBy('id')->get()->map(fn (AuditLog $log): array => [$log->event, $log->metadata])->all());

        $this->actingAs($this->accountWithRole(Role::SuperAdmin))->get(route('admin.audit-log.index'))->assertOk()
            ->assertSee('Entrée RH créée')->assertSee('Catégorie : modifiée')
            ->assertDontSee('Zyxwv')->assertDontSee('Formation');
    }

    public function test_the_database_refuses_an_inconsistent_entry(): void
    {
        $row = ['person_id' => $this->person->id, 'hr_category_id' => $this->category->id, 'start_half_day' => 4, 'version' => 1];

        foreach ([['end_half_day' => 4], ['end_half_day' => 5, 'version' => 0], ['end_half_day' => 5, 'person_id' => 999999]] as $invalid) {
            try {
                DB::table('hr_entries')->insert([...$row, ...$invalid]);
                $this->fail('Ligne incohérente acceptée.');
            } catch (QueryException) {
                $this->assertDatabaseCount('hr_entries', 0);
            }
        }
    }
}
