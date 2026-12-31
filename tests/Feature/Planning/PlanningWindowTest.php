<?php

namespace Tests\Feature\Planning;

use App\Enums\OperationColor;
use App\Enums\Role;
use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\Machine;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\Person;
use App\Support\HalfDay;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Lecture d'une fenêtre de la frise : contrat figé de la conception du
 * lot C, § 3.2, étendu par la conception des lots D et E, § 2 ; critères
 * C-3, C-4, V-1 à V-4 (vues), C-8 (nom et couleur actuels), C-10 (bornes réelles), C-12, C-19,
 * C-42 (type archivé affiché), D-1 (types actifs de la palette), lot E
 * (ressources et affectations, LE1, LE3, LE8).
 */
class PlanningWindowTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /**
     * Lundi 1er février 2027, matin. Ce mois compte exactement 28 jours, du
     * lundi au dimanche : sa fenêtre est [MONDAY, MONDAY + 56[.
     */
    private const MONDAY = 19782;

    protected function setUp(): void
    {
        parent::setUp();

        // C-4 : lundi 1er février 2027 à 0 h 30 à Paris, encore janvier en UTC.
        $this->travelTo(CarbonImmutable::parse('2027-01-31 23:30:00', 'UTC'));
        $this->actingAs($this->accountWithRole(Role::User));
    }

    /**
     * Contrat § 3.2 (lot C) et § 2 (lot D) : forme exacte de la réponse.
     */
    public function test_response_matches_the_contract_exactly(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);
        $order = ManufacturingOrder::factory()->create([
            'number' => 'OF-12', 'description' => 'Bride DN150 inox', 'position' => 4096,
            'customer' => 'Client A', 'delivery_date' => '2027-01-15',
        ]);
        $operation = Operation::factory()->for($order)->for($type)->between(self::MONDAY - 2, self::MONDAY + 8)->create();
        $durand = Person::factory()->create(['last_name' => 'Durand', 'first_name' => 'Zoé']);
        $martin = Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);
        $idle = Person::factory()->create(['last_name' => 'Bernard', 'first_name' => 'Luc']);
        $press = Machine::factory()->create(['name' => 'Presse', 'description' => null]);
        $lathe = Machine::factory()->create(['name' => 'Tour', 'description' => 'Tour CN 5 axes']);
        $operation->people()->attach([$martin->id, $durand->id]);
        $operation->machines()->attach([$lathe->id]);
        $absence = HrCategory::factory()->create(['name' => 'Absence', 'color' => OperationColor::Green]);
        $entry = HrEntry::factory()->for($idle)->for($absence, 'category')->between(self::MONDAY, self::MONDAY + 4)->create();

        $this->getJson(route('planning.window'))
            ->assertOk()
            ->assertExactJson([
                'window' => ['start' => self::MONDAY, 'end' => self::MONDAY + 56, 'today' => self::MONDAY],
                'generated_at' => '2027-02-01T00:30:00+01:00',
                'operation_types' => [
                    ['id' => $type->id, 'name' => 'Usinage', 'color' => '#0072B2', 'archived' => false],
                ],
                'manufacturing_orders' => [
                    ['id' => $order->id, 'number' => 'OF-12', 'description' => 'Bride DN150 inox',
                        'customer' => 'Client A', 'delivery_date' => '2027-01-15',
                        'completed' => false, 'position' => 4096, 'version' => 1, 'operations_count' => 1],
                ],
                'operations' => [
                    ['id' => $operation->id, 'manufacturing_order_id' => $order->id, 'operation_type_id' => $type->id,
                        'start' => self::MONDAY - 2, 'end' => self::MONDAY + 8, 'comment' => null, 'version' => 1,
                        'people' => [$durand->id, $martin->id], 'machines' => [$lathe->id]],
                ],
                // Entrées RH (section 21).
                'hr_entries' => [
                    ['id' => $entry->id, 'person_id' => $idle->id, 'hr_category_id' => $absence->id,
                        'start' => self::MONDAY, 'end' => self::MONDAY + 4, 'version' => 1],
                ],
                'hr_categories' => [
                    ['id' => $absence->id, 'name' => 'Absence', 'color' => '#009E73', 'archived' => false],
                ],
                // Toutes les ressources, affectées ou non, triées (lot E, § 2).
                'people' => [
                    ['id' => $idle->id, 'last_name' => 'Bernard', 'first_name' => 'Luc', 'active' => true],
                    ['id' => $durand->id, 'last_name' => 'Durand', 'first_name' => 'Zoé', 'active' => true],
                    ['id' => $martin->id, 'last_name' => 'Martin', 'first_name' => 'Claire', 'active' => true],
                ],
                'machines' => [
                    ['id' => $press->id, 'name' => 'Presse', 'description' => null],
                    ['id' => $lathe->id, 'name' => 'Tour', 'description' => 'Tour CN 5 axes'],
                ],
            ]);
    }

    public function test_empty_planning_returns_empty_lists(): void
    {
        $this->getJson(route('planning.window'))
            ->assertOk()
            ->assertJsonPath('operation_types', [])
            ->assertJsonPath('manufacturing_orders', [])
            ->assertJsonPath('operations', [])
            ->assertJsonPath('people', [])
            ->assertJsonPath('hr_entries', [])
            ->assertJsonPath('hr_categories', [])
            ->assertJsonPath('machines', []);
    }

    /**
     * V-1 à V-4 : période entière de la vue contenant la demi-journée.
     *
     * @return array<string, array{string, string, int, string, string}>
     */
    public static function periods(): array
    {
        // vue, date demandée, créneau, premier jour, lendemain du dernier jour
        return [
            'jour, matin' => ['day', '2027-01-06', 0, '2027-01-06', '2027-01-07'],
            'jour, après-midi' => ['day', '2027-01-06', 1, '2027-01-06', '2027-01-07'],
            'jour du changement d\'heure' => ['day', '2027-03-28', 1, '2027-03-28', '2027-03-29'],
            'semaine, dimanche après-midi' => ['week', '2027-01-10', 1, '2027-01-04', '2027-01-11'],
            'semaine à cheval sur deux années' => ['week', '2027-01-01', 0, '2026-12-28', '2027-01-04'],
            'mois de 31 jours, dernière demi-journée' => ['month', '2027-01-31', 1, '2027-01-01', '2027-02-01'],
            'mois de 31 jours, première demi-journée' => ['month', '2027-01-01', 0, '2027-01-01', '2027-02-01'],
            'mois de décembre' => ['month', '2026-12-31', 1, '2026-12-01', '2027-01-01'],
            'février bissextile' => ['month', '2028-02-29', 0, '2028-02-01', '2028-03-01'],
            'mois du changement d\'heure' => ['month', '2027-03-28', 0, '2027-03-01', '2027-04-01'],
            'avant l\'origine' => ['month', '1999-12-15', 1, '1999-12-01', '2000-01-01'],
        ];
    }

    #[DataProvider('periods')]
    public function test_view_returns_the_whole_period(string $view, string $date, int $slot, string $first, string $after): void
    {
        $this->getJson(route('planning.window', ['view' => $view, 'start' => HalfDay::fromDate($date, $slot)]))
            ->assertOk()
            ->assertJsonPath('window', [
                'start' => HalfDay::fromDate($first),
                'end' => HalfDay::fromDate($after),
                'today' => self::MONDAY,
            ]);
    }

    /**
     * C-4 : sans demi-journée demandée, période du jour courant à Paris ;
     * sans vue, le mois.
     */
    public function test_default_period_contains_today_in_paris(): void
    {
        foreach (['day' => 2, 'week' => 14, 'month' => 56, null => 56] as $view => $length) {
            $this->getJson(route('planning.window', array_filter(['view' => $view])))
                ->assertOk()
                ->assertJsonPath('window.start', self::MONDAY)
                ->assertJsonPath('window.end', self::MONDAY + $length);
        }
    }

    /**
     * V-1 : les opérations renvoyées sont celles de la période de la vue.
     */
    public function test_operations_follow_the_view(): void
    {
        $order = ManufacturingOrder::factory()->create();
        $today = Operation::factory()->for($order)->between(self::MONDAY + 1, self::MONDAY + 2)->create();
        $thisWeek = Operation::factory()->for($order)->between(self::MONDAY + 2, self::MONDAY + 4)->create();
        $thisMonth = Operation::factory()->for($order)->between(self::MONDAY + 14, self::MONDAY + 16)->create();
        Operation::factory()->for($order)->between(self::MONDAY + 56, self::MONDAY + 58)->create();

        foreach (['day' => [$today], 'week' => [$today, $thisWeek], 'month' => [$today, $thisWeek, $thisMonth]] as $view => $expected) {
            $this->assertSame(
                array_column($expected, 'id'),
                array_column($this->getJson(route('planning.window', ['view' => $view]))->json('operations'), 'id'),
            );
        }
    }

    /**
     * C-10 : seules les opérations qui chevauchent la fenêtre sont
     * renvoyées, avec leurs bornes réelles (end exclusif).
     */
    public function test_returns_only_operations_overlapping_the_window_with_real_bounds(): void
    {
        $order = ManufacturingOrder::factory()->create();
        $start = self::MONDAY;
        $end = self::MONDAY + 56;

        $inside = Operation::factory()->for($order)->between($start + 4, $start + 6)->create();
        $left = Operation::factory()->for($order)->between($start - 10, $start + 1)->create();
        $right = Operation::factory()->for($order)->between($end - 1, $end + 30)->create();
        $both = Operation::factory()->for($order)->between($start - 5, $end + 5)->create();
        Operation::factory()->for($order)->between($start - 10, $start)->create(); // finit au début
        Operation::factory()->for($order)->between($end, $end + 4)->create();     // commence à la fin

        $response = $this->getJson(route('planning.window'))->assertOk();

        $this->assertEqualsCanonicalizing(
            [$inside->id, $left->id, $right->id, $both->id],
            array_column($response->json('operations'), 'id'),
        );
        $this->assertSame(['start' => $start - 5, 'end' => $end + 5], array_intersect_key(
            collect($response->json('operations'))->firstWhere('id', $both->id),
            ['start' => 0, 'end' => 0],
        ));
        $this->assertSame(6, $response->json('manufacturing_orders.0.operations_count'));
    }

    /**
     * C-19 : les opérations d'un OF terminé ne sont renvoyées qu'avec le
     * filtre ; l'OF terminé, lui, est toujours renvoyé, à sa place.
     */
    public function test_completed_orders_operations_follow_the_filter(): void
    {
        $open = ManufacturingOrder::factory()->create(['position' => 1024]);
        $completed = ManufacturingOrder::factory()->completed()->create(['position' => 2048]);
        $openOperation = Operation::factory()->for($open)->between(self::MONDAY, self::MONDAY + 2)->create();
        $completedOperation = Operation::factory()->for($completed)->between(self::MONDAY, self::MONDAY + 2)->create();

        foreach ([[], ['completed' => 0]] as $query) {
            $response = $this->getJson(route('planning.window', $query))->assertOk();
            $this->assertSame([$openOperation->id], array_column($response->json('operations'), 'id'));
            $this->assertSame([$open->id, $completed->id], array_column($response->json('manufacturing_orders'), 'id'));
            $this->assertSame([false, true], array_column($response->json('manufacturing_orders'), 'completed'));
        }

        $response = $this->getJson(route('planning.window', ['completed' => 1]))->assertOk();
        $this->assertEqualsCanonicalizing(
            [$openOperation->id, $completedOperation->id],
            array_column($response->json('operations'), 'id'),
        );
    }

    /**
     * Ordre des lignes : position, puis identifiant ; OF sans opération
     * renvoyé (C-12) ; description vide renvoyée nulle.
     */
    public function test_orders_are_sorted_by_position_then_id(): void
    {
        $third = ManufacturingOrder::factory()->create(['position' => 3000, 'description' => '']);
        $first = ManufacturingOrder::factory()->create(['position' => -5]);
        $secondA = ManufacturingOrder::factory()->create(['position' => 100]);
        $secondB = ManufacturingOrder::factory()->create(['position' => 100]);

        $response = $this->getJson(route('planning.window'))->assertOk();

        $this->assertSame(
            [$first->id, $secondA->id, $secondB->id, $third->id],
            array_column($response->json('manufacturing_orders'), 'id'),
        );
        $this->assertNull(collect($response->json('manufacturing_orders'))->firstWhere('id', $third->id)['description']);
        $this->assertSame(0, collect($response->json('manufacturing_orders'))->firstWhere('id', $third->id)['operations_count']);
    }

    /**
     * C-8, C-42, D-1 : tous les types actifs (palette), utilisés ou non, et
     * les types archivés référencés par les opérations renvoyées, avec leur
     * nom et leur couleur actuels, triés par nom.
     */
    public function test_returns_active_and_referenced_types_with_current_name_and_color(): void
    {
        $order = ManufacturingOrder::factory()->create();
        $renamed = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);
        $archived = OperationType::factory()->archived()->create(['name' => 'Soudage', 'color' => OperationColor::Green]);
        $unused = OperationType::factory()->create(['name' => 'Inutilisé', 'color' => OperationColor::Pink]);
        Operation::factory()->for($order)->for($renamed)->between(self::MONDAY, self::MONDAY + 2)->create();
        Operation::factory()->for($order)->for($archived)->between(self::MONDAY + 2, self::MONDAY + 4)->create();

        $renamed->update(['name' => 'Usinage CN', 'color' => OperationColor::Teal]);

        $this->getJson(route('planning.window'))
            ->assertOk()
            ->assertJsonPath('operation_types', [
                ['id' => $unused->id, 'name' => 'Inutilisé', 'color' => '#CC79A7', 'archived' => false],
                ['id' => $archived->id, 'name' => 'Soudage', 'color' => '#009E73', 'archived' => true],
                ['id' => $renamed->id, 'name' => 'Usinage CN', 'color' => '#00798C', 'archived' => false],
            ]);
    }

    /**
     * D-1 : un type archivé sans opération dans la fenêtre n'est pas
     * renvoyé (absent de la palette) ; rétabli, il revient.
     */
    public function test_d1_unreferenced_archived_type_is_omitted_until_restored(): void
    {
        $active = OperationType::factory()->create(['name' => 'Peinture']);
        $archived = OperationType::factory()->archived()->create(['name' => 'Ébavurage']);
        // Opération hors de la fenêtre : le type n'est pas référencé.
        Operation::factory()->for($archived)->between(self::MONDAY - 40, self::MONDAY - 30)->create();

        $this->assertSame([$active->id], array_column($this->getJson(route('planning.window'))->json('operation_types'), 'id'));

        $this->post(route('settings.operation-types.restore', $archived))->assertSessionHasNoErrors();

        $this->assertEqualsCanonicalizing(
            [$active->id, $archived->id],
            array_column($this->getJson(route('planning.window'))->json('operation_types'), 'id'),
        );
    }

    /**
     * Volume (C-43, E-11) : nombre de requêtes constant, sans N+1, quel que
     * soit le nombre d'opérations et d'affectations : OF, opérations,
     * affectations des personnes, des machines, types, entrées et catégories
     * RH, personnes, machines.
     */
    public function test_reads_with_a_constant_number_of_queries(): void
    {
        $this->assertSame(9, $this->windowQueryCount(1));
        $this->assertSame(9, $this->windowQueryCount(5));
    }

    private function windowQueryCount(int $orders): int
    {
        $people = Person::factory()->count(3)->create();
        $machines = Machine::factory()->count(2)->create();

        foreach (ManufacturingOrder::factory()->count($orders)->create() as $order) {
            foreach (Operation::factory()->count(3)->for($order)->between(self::MONDAY, self::MONDAY + 4)->create() as $operation) {
                $operation->people()->attach($people->pluck('id'));
                $operation->machines()->attach($machines->pluck('id'));
            }
        }

        $people->each(fn (Person $person) => HrEntry::factory()->for($person)->between(self::MONDAY, self::MONDAY + 2)->create());

        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->getJson(route('planning.window'))->assertOk();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->pluck('query')
            ->filter(fn (string $sql): bool => preg_match('/manufacturing_orders|operation|people|machines|hr_/', $sql) === 1)
            ->count();
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidQueries(): array
    {
        return [
            'début non entier' => [['start' => 'abc'], 'start'],
            'début décimal' => [['start' => '14.5'], 'start'],
            'vue inconnue' => [['view' => 'year'], 'view'],
            'vue en liste' => [['view' => ['day']], 'view'],
            'début trop loin' => [['start' => 1_000_006], 'start'],
            'début trop tôt' => [['start' => -1_000_006], 'start'],
            'filtre invalide' => [['completed' => 2], 'completed'],
            'filtre textuel' => [['completed' => 'oui'], 'completed'],
        ];
    }

    /**
     * @param  array<string, mixed>  $query
     */
    #[DataProvider('invalidQueries')]
    public function test_invalid_query_is_refused_with_422(array $query, string $field): void
    {
        $this->getJson(route('planning.window', $query))
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    public function test_validation_messages_are_in_french(): void
    {
        $this->getJson(route('planning.window', ['start' => 'abc']))
            ->assertUnprocessable()
            ->assertJsonPath('errors.start.0', 'Le champ début de la fenêtre doit être un nombre entier.');
    }

    /**
     * La route d'actualisation renvoie la même réponse que la lecture.
     */
    public function test_refresh_route_returns_the_same_response(): void
    {
        $order = ManufacturingOrder::factory()->create();
        Operation::factory()->for($order)->between(self::MONDAY, self::MONDAY + 4)->create();

        $this->assertSame(
            $this->getJson(route('planning.window', ['view' => 'week', 'start' => self::MONDAY + 14]))->json(),
            $this->getJson(route('planning.window.refresh', ['view' => 'week', 'start' => self::MONDAY + 14]))->json(),
        );
    }
}
