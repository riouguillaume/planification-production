<?php

namespace Tests\Feature\Planning;

use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\User;
use App\Support\HalfDay;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanningDemoSeeder;
use Database\Seeders\PlanningVolumeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Jeu de volume de la mesure C-43 : protection hors local et test (LC12),
 * volumes, chevauchements et débordements, second chargement refusé.
 */
class PlanningVolumeSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_refuses_to_run_outside_local_and_testing(): void
    {
        foreach (['production', 'prod', 'staging'] as $environment) {
            $this->app['env'] = $environment;

            try {
                $this->app->make(PlanningVolumeSeeder::class)->run();
                $this->fail("Chargement accepté en environnement {$environment}.");
            } catch (RuntimeException $exception) {
                $this->assertSame('Données de volume interdites hors local et test.', $exception->getMessage());
            }
        }

        $this->assertSame(0, ManufacturingOrder::query()->count());
        $this->assertSame(0, Operation::query()->count());
        $this->assertSame(0, OperationType::query()->count());
    }

    public function test_creates_the_volumes_of_c43(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-06 10:00:00', 'Europe/Paris'));
        $this->seed(PlanningVolumeSeeder::class);

        $start = HalfDay::currentWeekStart();
        $end = $start + 70;

        $this->assertSame(80, ManufacturingOrder::query()->open()->count());
        $this->assertSame(8, ManufacturingOrder::query()->open()->doesntHave('operations')->count());
        $this->assertSame(80, ManufacturingOrder::query()->completed()->count());
        $this->assertSame(0, ManufacturingOrder::query()->where('number', 'not like', 'VOL-%')->count());

        $openOperations = Operation::query()->whereHas('manufacturingOrder', fn ($q) => $q->open());
        $visible = (clone $openOperations)->where('start_half_day', '<', $end)->where('end_half_day', '>', $start);
        $this->assertSame(72 * 15, $openOperations->count());
        $this->assertSame(72 * 15, $visible->count());

        // Débordements à gauche et à droite de la fenêtre.
        $this->assertTrue((clone $openOperations)->where('start_half_day', '<', $start)->exists());
        $this->assertTrue((clone $openOperations)->where('end_half_day', '>', $end)->exists());

        // OF terminés : 10 opérations chacun, dans la fenêtre.
        ManufacturingOrder::query()->completed()->withCount('operations')->get()
            ->each(fn (ManufacturingOrder $order) => $this->assertSame(10, $order->operations_count));
        $this->assertSame(800, Operation::query()
            ->whereHas('manufacturingOrder', fn ($q) => $q->completed())
            ->where('start_half_day', '<', $end)->where('end_half_day', '>', $start)
            ->count());
    }

    /**
     * Chevauchements sur trois niveaux : à une demi-journée donnée, trois
     * opérations d'un même OF se recouvrent.
     */
    public function test_operations_overlap_on_three_levels(): void
    {
        $this->seed(PlanningVolumeSeeder::class);

        $order = ManufacturingOrder::query()->open()->has('operations')->with('operations')->first();
        $maxOverlap = 0;

        foreach ($order->operations as $operation) {
            $at = $operation->start_half_day;
            $overlap = $order->operations->filter(fn (Operation $o) => $o->start_half_day <= $at && $o->end_half_day > $at)->count();
            $maxOverlap = max($maxOverlap, $overlap);
        }

        $this->assertSame(3, $maxOverlap);
    }

    /**
     * Les OF du jeu suivent ceux déjà présents, dans l'ordre naturel des
     * numéros ; aucune donnée existante n'est modifiée.
     */
    public function test_orders_are_appended_in_natural_order_after_existing_ones(): void
    {
        $this->seed(PlanningDemoSeeder::class);
        $before = ManufacturingOrder::query()->inDisplayOrder()->get(['id', 'number', 'position', 'version'])->toArray();

        $this->seed(PlanningVolumeSeeder::class);

        $numbers = ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all();
        $this->assertSame(array_column($before, 'number'), array_slice($numbers, 0, count($before)));
        $this->assertSame('VOL-001', $numbers[count($before)]);
        $this->assertSame('VOL-180', end($numbers));
        $this->assertSame($before, ManufacturingOrder::query()->whereIn('id', array_column($before, 'id'))
            ->inDisplayOrder()->get(['id', 'number', 'position', 'version'])->toArray());
    }

    public function test_a_second_load_is_refused_without_creating_anything(): void
    {
        $this->seed(PlanningVolumeSeeder::class);
        $orders = ManufacturingOrder::query()->count();
        $operations = Operation::query()->count();

        try {
            $this->seed(PlanningVolumeSeeder::class);
            $this->fail('Second chargement accepté.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('déjà chargées', $exception->getMessage());
        }

        $this->assertSame($orders, ManufacturingOrder::query()->count());
        $this->assertSame($operations, Operation::query()->count());
    }

    /**
     * La fenêtre servie à la frise contient tout le jeu (lecture sans
     * erreur, filtre des terminés compris).
     */
    public function test_planning_window_serves_the_volume(): void
    {
        $this->seed(PlanningVolumeSeeder::class);
        $user = User::factory()->withTwoFactor()->create();

        $response = $this->actingAs($user)->getJson(route('planning.window', ['completed' => 1]))->assertOk();

        $this->assertCount(160, $response->json('manufacturing_orders'));
        $this->assertCount(72 * 15 + 800, $response->json('operations'));
    }
}
