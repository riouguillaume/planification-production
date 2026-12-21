<?php

namespace Tests\Feature\Planning;

use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Support\HalfDay;
use Carbon\CarbonImmutable;
use Database\Seeders\PlanningDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

/**
 * Données de démonstration de la frise (C-41, QC12, LC12) et ordre initial
 * des lignes (C-20).
 */
class PlanningDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * C-41 : en production, le chargement est refusé par l'application et
     * aucune donnée n'est créée.
     */
    public function test_refuses_to_run_outside_local_and_testing(): void
    {
        foreach (['production', 'prod', 'staging'] as $environment) {
            $this->app['env'] = $environment;

            try {
                // Appel direct : en production, la commande db:seed demande
                // d'abord une confirmation (--force la contourne).
                $this->app->make(PlanningDemoSeeder::class)->run();
                $this->fail("Chargement accepté en environnement {$environment}.");
            } catch (RuntimeException $exception) {
                $this->assertSame('Données de démonstration interdites hors local et test.', $exception->getMessage());
            }
        }

        $this->assertSame(0, ManufacturingOrder::query()->count());
        $this->assertSame(0, Operation::query()->count());
        $this->assertSame(0, OperationType::query()->count());
    }

    /**
     * C-20 : lignes initialement triées par numéro en tri naturel,
     * insensible à la casse.
     */
    public function test_orders_are_positioned_in_natural_number_order(): void
    {
        $this->seed(PlanningDemoSeeder::class);

        $numbers = ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all();

        $this->assertLessThan(array_search('of-3', $numbers, true), array_search('OF-2', $numbers, true));
        $this->assertLessThan(array_search('OF-4', $numbers, true), array_search('of-3', $numbers, true));
        $this->assertLessThan(array_search('OF-10', $numbers, true), array_search('OF-4', $numbers, true));
        // C-58 : suites de chiffres comparées par valeur, zéros de tête compris.
        $this->assertLessThan(array_search('OF-0125', $numbers, true), array_search('OF-10', $numbers, true));
    }

    /**
     * QC12 : jeu couvrant les cas d'affichage, visible dans la fenêtre
     * d'ouverture.
     */
    public function test_demo_data_covers_the_display_cases(): void
    {
        $this->travelTo(CarbonImmutable::parse('2027-01-06 10:00:00', 'Europe/Paris'));
        $this->seed(PlanningDemoSeeder::class);

        $start = HalfDay::currentWeekStart();
        $end = $start + 70;

        $this->assertTrue(ManufacturingOrder::query()->completed()->exists());
        $this->assertTrue(ManufacturingOrder::query()->open()->doesntHave('operations')->exists());
        $this->assertTrue(ManufacturingOrder::query()->whereNull('description')->exists());
        $this->assertTrue(ManufacturingOrder::query()->where('description', 'Perçage du bâti')->exists());
        $this->assertTrue(ManufacturingOrder::query()->whereRaw('CHAR_LENGTH(description) > 100')->exists());

        $visible = Operation::query()->overlapping($start, $end);
        $this->assertTrue((clone $visible)->where('start_half_day', '<', $start)->where('end_half_day', '<=', $end)->exists(), 'débordement à gauche');
        $this->assertTrue((clone $visible)->where('start_half_day', '>=', $start)->where('end_half_day', '>', $end)->exists(), 'débordement à droite');
        $this->assertTrue((clone $visible)->where('start_half_day', '<', $start)->where('end_half_day', '>', $end)->exists(), 'débordement des deux côtés');
        $this->assertTrue(Operation::query()->where('end_half_day', '<=', $start)->exists(), 'entièrement avant');
        $this->assertTrue(Operation::query()->where('start_half_day', '>=', $end)->exists(), 'entièrement après');

        // Chevauchement sur trois niveaux dans « OF-2 ».
        $of2 = ManufacturingOrder::query()->where('number', 'OF-2')->firstOrFail();
        $this->assertSame(3, $this->maxConcurrent($of2->operations()->get()->all()));
    }

    public function test_reuses_existing_active_types(): void
    {
        $type = OperationType::factory()->create();

        $this->seed(PlanningDemoSeeder::class);

        $this->assertSame(1, OperationType::query()->count());
        $this->assertSame(Operation::query()->count(), Operation::query()->where('operation_type_id', $type->id)->count());
    }

    public function test_refuses_a_second_run_without_touching_existing_data(): void
    {
        $this->seed(PlanningDemoSeeder::class);
        $orders = ManufacturingOrder::query()->count();
        $operations = Operation::query()->count();

        $this->expectException(RuntimeException::class);

        try {
            $this->seed(PlanningDemoSeeder::class);
        } finally {
            $this->assertSame($orders, ManufacturingOrder::query()->count());
            $this->assertSame($operations, Operation::query()->count());
        }
    }

    /**
     * @param  list<Operation>  $operations
     */
    private function maxConcurrent(array $operations): int
    {
        $max = 0;
        foreach ($operations as $operation) {
            $concurrent = count(array_filter($operations, fn (Operation $other): bool => $other->start_half_day <= $operation->start_half_day
                && $other->end_half_day > $operation->start_half_day));
            $max = max($max, $concurrent);
        }

        return $max;
    }
}
