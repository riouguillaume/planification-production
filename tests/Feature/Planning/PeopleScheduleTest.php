<?php

namespace Tests\Feature\Planning;

use App\Enums\PlanningView;
use App\Enums\Role;
use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\Machine;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\Person;
use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Services\Planning\PeopleSchedulePdf;
use App\Services\Planning\PeopleScheduleQuery;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Planning des ressources humaines en PDF (spécification 002, section 20 ;
 * critères PDF-1 à PDF-8). Le contenu est contrôlé sur le HTML remis à
 * dompdf, la mise en page sur le nombre et le format des pages du fichier.
 */
class PeopleScheduleTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /** Lundi 1er février 2027, matin. */
    private const MONDAY = 19782;

    private string $html = '';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-02-03 09:15:00', 'UTC'));
        View::composer('pdf.people-schedule', function ($view): void {
            // Rendu capté sans repasser par ce composeur.
            $this->html = $view->getFactory()->getEngineResolver()->resolve('blade')
                ->get($view->getPath(), [...$view->getFactory()->getShared(), ...$view->getData()]);
        });
    }

    private function operation(int $start, int $end, array $order = [], ?Person $person = null): Operation
    {
        $operation = Operation::factory()
            ->for(ManufacturingOrder::factory()->create($order))
            ->for(OperationType::factory())
            ->between(self::MONDAY + $start, self::MONDAY + $end)
            ->create();

        if ($person) {
            $operation->people()->attach($person);
        }

        return $operation;
    }

    private function export(array $parameters): string
    {
        $response = $this->actingAs($this->accountWithRole(Role::User))
            ->get(route('planning.people-schedule', $parameters))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-', $response->getContent());

        return $response->getContent();
    }

    public function test_guest_and_account_without_totp_are_refused(): void
    {
        $url = route('planning.people-schedule', ['view' => 'day']);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->state(['role' => Role::User])->create())
            ->get($url)->assertRedirect(route('two-factor.setup'));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function pageOrigins(): array
    {
        return [
            'local, HTTP' => ['http://localhost', false],
            'HTTPS' => ['https://localhost', false],
            'production, HTTPS' => ['https://planification.example.fr', true],
            // Protocole mal détecté : le lien ne doit pas en dépendre.
            'production, HTTPS vu comme HTTP' => ['http://planification.example.fr', true],
        ];
    }

    /**
     * Lien relatif et réponse directe : le téléchargement garde le schéma et
     * l'hôte de la page, sans contenu mixte possible.
     */
    #[DataProvider('pageOrigins')]
    public function test_download_keeps_the_scheme_of_the_page(string $origin, bool $production): void
    {
        $this->actingAs($this->accountWithRole(Role::User));

        if ($production) {
            config(['app.url' => 'https://planification.example.fr']);
            // Le temps du forçage seulement : ensuite, TrustHosts garderait
            // l'hôte en statique pour les tests suivants.
            $this->app['env'] = 'production';
            (new AppServiceProvider($this->app))->boot();
            $this->app['env'] = 'testing';
        }

        $this->get($origin.'/planning')->assertOk()
            ->assertSee('data-people-schedule-url="/planning/people-schedule"', false);

        $response = $this->get($origin.'/planning/people-schedule?view=day&start='.self::MONDAY)
            ->assertOk()
            ->assertHeaderMissing('Location')
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'attachment; filename="planning-ressources-humaines-2027-02-01.pdf"');

        $this->assertSame(str_starts_with($origin, 'https://'), $response->headers->has('Strict-Transport-Security'));
    }

    /**
     * Le HTTPS n'est imposé qu'en production, même si APP_URL est en https :
     * en local, les autres liens restent aussi dans le schéma de la page.
     */
    public function test_https_is_not_forced_outside_production(): void
    {
        config(['app.url' => 'https://planification.example.fr']);
        (new AppServiceProvider($this->app))->boot();

        $this->actingAs($this->accountWithRole(Role::User))
            ->get('http://localhost/planning')->assertOk()
            ->assertSee('data-window-url="http://localhost/planning/window"', false);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function invalidParameters(): array
    {
        return [
            'vue absente' => [[]],
            'vue mois' => [['view' => 'month']],
            'vue inconnue' => [['view' => 'year']],
            'début invalide' => [['view' => 'day', 'start' => 'abc']],
            'début hors bornes' => [['view' => 'day', 'start' => 1_000_001]],
        ];
    }

    #[DataProvider('invalidParameters')]
    public function test_invalid_parameters_are_refused(array $parameters): void
    {
        $this->actingAs($this->accountWithRole(Role::User))
            ->getJson(route('planning.people-schedule', $parameters))
            ->assertUnprocessable();
    }

    public function test_day_is_portrait_and_covers_the_displayed_day_only(): void
    {
        $person = Person::factory()->create(['last_name' => 'Durand', 'first_name' => 'Zoé']);
        $this->operation(2, 3, ['number' => 'OF-MARDI', 'customer' => 'Client A', 'description' => 'Bride'], $person);
        $this->operation(4, 5, ['number' => 'OF-MERCREDI'], $person);

        $pdf = $this->export(['view' => 'day', 'start' => self::MONDAY + 3]);

        $this->assertStringContainsString('/MediaBox [0.000 0.000 595.280 841.890]', $pdf);
        $this->assertStringContainsString('Mardi 2 février 2027', $this->html);
        $this->assertStringContainsString('Durand Zoé', $this->html);
        $this->assertStringContainsString('OF-MARDI</span>&nbsp;· Client A'."\u{A0}".'· Bride', $this->html);
        $this->assertStringNotContainsString('OF-MERCREDI', $this->html);
        // Heure de Paris.
        $this->assertStringContainsString('Généré le 03/02/2027<br>à 10:15', $this->html);
    }

    public function test_week_is_landscape_and_covers_monday_to_sunday(): void
    {
        $person = Person::factory()->create();
        $this->operation(13, 14, ['number' => 'OF-DIMANCHE'], $person);
        $this->operation(14, 15, ['number' => 'OF-SUIVANTE'], $person);

        $pdf = $this->export(['view' => 'week', 'start' => self::MONDAY + 5]);

        $this->assertStringContainsString('/MediaBox [0.000 0.000 841.890 595.280]', $pdf);
        $this->assertStringContainsString('Semaine 5 : du lundi 1er février 2027 au dimanche 7 février 2027', $this->html);
        $this->assertSame(7, substr_count($this->html, '>Matin</th>'));
        $this->assertStringContainsString('OF-DIMANCHE', $this->html);
        $this->assertStringNotContainsString('OF-SUIVANTE', $this->html);
    }

    public function test_filename_names_the_period(): void
    {
        $this->actingAs($this->accountWithRole(Role::User));

        $this->get(route('planning.people-schedule', ['view' => 'day', 'start' => self::MONDAY + 2]))
            ->assertHeader('Content-Disposition', 'attachment; filename="planning-ressources-humaines-2027-02-02.pdf"');
        $this->get(route('planning.people-schedule', ['view' => 'week', 'start' => self::MONDAY + 2]))
            ->assertHeader('Content-Disposition', 'attachment; filename="planning-ressources-humaines-semaine-du-2027-02-01.pdf"');
    }

    public function test_only_people_assigned_in_the_period_are_listed_without_machines(): void
    {
        $assigned = Person::factory()->create(['last_name' => 'Affectée']);
        $later = Person::factory()->create(['last_name' => 'Plustard']);
        Person::factory()->create(['last_name' => 'Jamais']);
        $this->operation(0, 1, [], $assigned)->machines()->attach(Machine::factory()->create(['name' => 'Presse X']));
        $this->operation(20, 21, [], $later);

        $this->export(['view' => 'week', 'start' => self::MONDAY]);

        $this->assertStringContainsString('Affectée', $this->html);
        $this->assertStringNotContainsString('Plustard', $this->html);
        $this->assertStringNotContainsString('Jamais', $this->html);
        $this->assertStringNotContainsString('Presse X', $this->html);
    }

    public function test_empty_period_gives_a_readable_document(): void
    {
        $this->export(['view' => 'day', 'start' => self::MONDAY]);

        $this->assertStringContainsString('Aucune affectation ni entrée RH sur cette période.', $this->html);
    }

    public function test_completed_filter_follows_the_screen(): void
    {
        $person = Person::factory()->create();
        $this->operation(0, 1, ['number' => 'OF-ENCOURS'], $person);
        $this->operation(1, 2, ['number' => 'OF-TERMINE'], $person)
            ->manufacturingOrder->forceFill(['completed_at' => now()])->save();

        $this->export(['view' => 'day', 'start' => self::MONDAY]);
        $this->assertStringContainsString('OF-ENCOURS', $this->html);
        $this->assertStringNotContainsString('OF-TERMINE', $this->html);

        $this->export(['view' => 'day', 'start' => self::MONDAY, 'completed' => 1]);
        $this->assertStringNotContainsString('OF-ENCOURS', $this->html);
        $this->assertStringContainsString('OF-TERMINE', $this->html);
        $this->assertStringContainsString('– OF terminés', $this->html);
    }

    public function test_overlapping_operations_are_stacked_and_clipped_to_the_period(): void
    {
        $person = Person::factory()->create();
        $before = $this->operation(-3, 4, [], $person);
        $inside = $this->operation(2, 6, [], $person);
        $after = $this->operation(4, 20, [], $person);

        $rows = app(PeopleScheduleQuery::class)->get(self::MONDAY, self::MONDAY + 14, false);

        $this->assertCount(1, $rows);
        $this->assertSame(
            [[
                [$before->id, 0, 4, true, false],
                [$after->id, 4, 14, false, true],
            ], [
                [$inside->id, 2, 6, false, false],
            ]],
            array_map(fn (array $track): array => array_map(fn (array $bar): array => [
                $bar['item']->id,
                $bar['start'] - self::MONDAY,
                $bar['end'] - self::MONDAY,
                $bar['continues_before'],
                $bar['continues_after'],
            ], $track), $rows[0]['tracks']),
        );
    }

    public function test_customer_already_in_the_description_is_not_repeated(): void
    {
        $person = Person::factory()->create();
        $this->operation(0, 1, ['number' => 'OF260272', 'customer' => 'Médiaco  Lift', 'description' => 'MEDIACO LIFT - Support THL'], $person);

        $this->export(['view' => 'day', 'start' => self::MONDAY]);

        $this->assertStringContainsString('OF260272</span>&nbsp;· MEDIACO LIFT - Support THL', $this->html);
        $this->assertStringNotContainsString('Médiaco', $this->html);
    }

    public function test_free_text_is_escaped(): void
    {
        $this->operation(0, 1, ['description' => '<img src="file:///etc/passwd">'], Person::factory()->create());

        $this->export(['view' => 'day', 'start' => self::MONDAY]);

        $this->assertStringNotContainsString('<img src="file:', $this->html);
        $this->assertStringContainsString('&lt;img src=', $this->html);
    }

    public function test_number_of_queries_does_not_grow_and_pages_are_added(): void
    {
        foreach (range(1, 40) as $index) {
            $this->operation(0, 3, [], $person = Person::factory()->create());
            HrEntry::factory()->for($person)->between(self::MONDAY + 4, self::MONDAY + 6)->create();
        }

        DB::enableQueryLog();
        $rows = app(PeopleScheduleQuery::class)->get(self::MONDAY, self::MONDAY + 14, false);
        $this->assertCount(6, DB::getQueryLog());
        $this->assertCount(40, $rows);

        $pdf = app(PeopleSchedulePdf::class)->render(PlanningView::Week, self::MONDAY, self::MONDAY + 14, $rows, false);
        $this->assertGreaterThan(1, preg_match_all('#/Type /Page\b#', $pdf));
    }

    public function test_exports_are_limited(): void
    {
        $this->actingAs($this->accountWithRole(Role::User));
        $url = route('planning.people-schedule', ['view' => 'month']);

        foreach (range(1, 20) as $attempt) {
            $this->getJson($url)->assertUnprocessable();
        }

        $this->getJson($url)->assertTooManyRequests();
    }

    /**
     * HR-8 (LK6) : entrées RH et leurs catégories, y compris pour une
     * personne sans opération et avec les seuls OF terminés.
     */
    public function test_hr8_hr_entries_are_exported_whatever_the_order_filter(): void
    {
        $absent = Person::factory()->create(['last_name' => 'Sansof']);
        $both = Person::factory()->create(['last_name' => 'Mixte']);
        $absence = HrCategory::factory()->create(['name' => 'Absence <b>', 'color' => '#CC79A7']);
        HrEntry::factory()->for($absent)->for($absence, 'category')->between(self::MONDAY - 4, self::MONDAY + 2)->create();
        HrEntry::factory()->for($both)->for($absence, 'category')->between(self::MONDAY, self::MONDAY + 2)->create();
        HrEntry::factory()->for(Person::factory()->create(['last_name' => 'Horsperiode']))->between(self::MONDAY + 14, self::MONDAY + 16)->create();
        $this->operation(1, 3, ['number' => 'OF-77'], $both);

        foreach ([0, 1] as $completed) {
            $this->export(['view' => 'week', 'start' => self::MONDAY, 'completed' => $completed]);

            $this->assertSame(2, substr_count($this->html, 'class="barre rh"'));
            $this->assertStringContainsString('Sansof', $this->html);
            $this->assertStringNotContainsString('Horsperiode', $this->html);
            $this->assertStringContainsString('<span class="of">Absence &lt;b&gt;</span>', $this->html);
            $this->assertMatchesRegularExpression('/legende.*pastille-rh.*Absence &lt;b&gt;/s', $this->html);
            $this->assertSame($completed === 0, str_contains($this->html, 'OF-77'));
        }

        // Simultanées : deux pistes pour la même personne.
        $rows = app(PeopleScheduleQuery::class)->get(self::MONDAY, self::MONDAY + 14, false);
        $this->assertSame([2, 1], array_map(fn (array $row): int => count($row['tracks']), $rows));
    }
}
