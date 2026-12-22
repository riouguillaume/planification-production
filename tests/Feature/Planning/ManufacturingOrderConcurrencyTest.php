<?php

namespace Tests\Feature\Planning;

use App\Actions\Planning\CompleteManufacturingOrder;
use App\Actions\Planning\CreateManufacturingOrder;
use App\Actions\Planning\DeleteManufacturingOrder;
use App\Actions\Planning\ReopenManufacturingOrder;
use App\Actions\Planning\UpdateManufacturingOrder;
use App\Enums\Role;
use App\Exceptions\ManufacturingOrderMissing;
use App\Exceptions\ManufacturingOrderStale;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\User;
use App\Rules\UniqueManufacturingOrderNumber;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Modifications simultanées des OF (spécification 002, lot C, G8, LC8 ;
 * conception, § 2.4 et § 3.3) : C-26 et C-27.
 */
class ManufacturingOrderConcurrencyTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $first;

    private User $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->first = $this->accountWithRole(Role::User);
        $this->second = $this->accountWithRole(Role::User);
    }

    /**
     * C-26 : deux utilisateurs ouvrent la même modification ; le second est
     * refusé (409 « stale ») avec l'OF actuel, puis reprend sa saisie avec
     * la nouvelle version et l'enregistre.
     */
    public function test_c26_second_modification_is_refused_with_the_current_order_then_succeeds(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-12', 'description' => 'Bride', 'position' => 1024]);
        Operation::factory()->count(2)->for($order)->create();

        $this->actingAs($this->first)
            ->putJson(route('planning.orders.update', $order), ['number' => 'OF-12', 'description' => 'Bride inox', 'version' => 1])
            ->assertOk();

        $this->actingAs($this->second)
            ->putJson(route('planning.orders.update', $order), ['number' => 'OF-12', 'description' => 'Bride acier', 'version' => 1])
            ->assertConflict()
            ->assertExactJson([
                'message' => ManufacturingOrderStale::MESSAGE,
                'code' => 'stale',
                'manufacturing_order' => [
                    'id' => $order->id,
                    'number' => 'OF-12',
                    'description' => 'Bride inox',
                    'customer' => null,
                    'delivery_date' => null,
                    'completed' => false,
                    'position' => 1024,
                    'version' => 2,
                    'operations_count' => 2,
                ],
            ]);

        $this->assertSame('Bride inox', $order->fresh()->description);
        $this->assertDatabaseCount('audit_logs', 1);

        $this->actingAs($this->second)
            ->putJson(route('planning.orders.update', $order), ['number' => 'OF-12', 'description' => 'Bride acier', 'version' => 2])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.version', 3);
    }

    /**
     * C-26, LC8 : terminer, rouvrir et supprimer un OF modifié entre-temps
     * sont refusés ; relancés avec la version rechargée, ils aboutissent.
     */
    public function test_c26_actions_without_input_are_refused_on_a_stale_version_and_succeed_when_retried(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);

        // Le premier utilisateur termine l'OF (version 2).
        $this->actingAs($this->first)->postJson(route('planning.orders.complete', $order), ['version' => 1])->assertOk();

        // Le second, resté sur la version 1, tente de terminer, rouvrir, supprimer.
        $this->actingAs($this->second)->postJson(route('planning.orders.complete', $order), ['version' => 1])
            ->assertConflict()
            ->assertJsonPath('code', 'stale')
            ->assertJsonPath('manufacturing_order.completed', true)
            ->assertJsonPath('manufacturing_order.version', 2);
        $this->actingAs($this->second)->deleteJson(route('planning.orders.reopen', $order), ['version' => 1])
            ->assertConflict()->assertJsonPath('code', 'stale');
        $this->actingAs($this->second)->deleteJson(route('planning.orders.destroy', $order), ['version' => 1])
            ->assertConflict()->assertJsonPath('code', 'stale');

        $this->assertModelExists($order);
        $this->assertSame(2, $order->fresh()->version);
        $this->assertDatabaseCount('audit_logs', 1);

        // Relancées par l'utilisateur avec la version rechargée : acceptées.
        $this->actingAs($this->second)->deleteJson(route('planning.orders.reopen', $order), ['version' => 2])->assertOk();
        $this->actingAs($this->second)->deleteJson(route('planning.orders.destroy', $order), ['version' => 3])->assertOk();
        $this->assertModelMissing($order);
    }

    /**
     * C-26 : un déplacement dans l'ordre et les changements d'opérations ne
     * comptent pas comme modification (la version ne change pas).
     */
    public function test_c26_position_and_operation_changes_do_not_count_as_modification(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);

        $order->forceFill(['position' => 99 * 1024])->save();
        Operation::factory()->for($order)->create();

        $this->actingAs($this->second)
            ->putJson(route('planning.orders.update', $order), ['number' => 'OF-1', 'description' => 'Bride', 'version' => 1])
            ->assertOk();
    }

    /**
     * C-27 : action sur un OF supprimé entre-temps (liaison de la route) :
     * 404 JSON « missing », rien n'est créé.
     */
    public function test_c27_actions_on_a_deleted_order_are_refused_at_route_binding(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);
        $this->actingAs($this->first)->deleteJson(route('planning.orders.destroy', $order), ['version' => 1])->assertOk();

        $requests = [
            ['PUT', route('planning.orders.update', $order), ['number' => 'OF-1', 'version' => 1]],
            ['POST', route('planning.orders.complete', $order), ['version' => 1]],
            ['DELETE', route('planning.orders.reopen', $order), ['version' => 1]],
            ['DELETE', route('planning.orders.destroy', $order), ['version' => 1]],
        ];

        foreach ($requests as [$method, $uri, $data]) {
            $this->actingAs($this->second)->json($method, $uri, $data)
                ->assertNotFound()
                ->assertExactJson(['message' => "Cet OF n'existe plus.", 'code' => 'missing']);
        }

        $this->assertDatabaseCount('manufacturing_orders', 0);
        $this->assertDatabaseCount('audit_logs', 1);
    }

    /**
     * C-27 : OF supprimé entre la liaison de la route et l'écriture
     * (relecture sous verrou) : même réponse, exception non consignée dans
     * les journaux techniques.
     */
    public function test_c27_deletion_after_binding_is_rendered_as_missing_and_not_reported(): void
    {
        $cases = [
            [UpdateManufacturingOrder::class, 'PUT', 'planning.orders.update', ['number' => 'OF-1', 'version' => 1]],
            [CompleteManufacturingOrder::class, 'POST', 'planning.orders.complete', ['version' => 1]],
            [ReopenManufacturingOrder::class, 'DELETE', 'planning.orders.reopen', ['version' => 1]],
            [DeleteManufacturingOrder::class, 'DELETE', 'planning.orders.destroy', ['version' => 1]],
        ];

        Log::spy();

        foreach ($cases as [$action, $method, $route, $data]) {
            $order = ManufacturingOrder::factory()->completed()->create(['number' => 'OF-1']);
            $this->app->resolving($action, fn () => ManufacturingOrder::query()->whereKey($order->id)->delete());

            $this->actingAs($this->first)->json($method, route($route, $order), $data)
                ->assertNotFound()
                ->assertExactJson(['message' => ManufacturingOrderMissing::MESSAGE, 'code' => 'missing']);
        }

        Log::shouldNotHaveReceived('error');
        $this->assertDatabaseCount('manufacturing_orders', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * Course sur l'unicité : l'index UNIQUE refuse le second numéro, qui
     * devient une erreur de validation sur « number ».
     */
    public function test_unique_index_refusal_becomes_a_validation_error(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF-12']);
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);

        $calls = [
            fn () => app(CreateManufacturingOrder::class)(['number' => 'of-12', 'description' => null], $this->first),
            fn () => app(UpdateManufacturingOrder::class)($order, ['number' => 'of-12', 'description' => null], 1, $this->first),
        ];

        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('Doublon non refusé.');
            } catch (ValidationException $exception) {
                $this->assertSame(['number' => [UniqueManufacturingOrderNumber::MESSAGE]], $exception->errors());
            }
        }

        $this->assertSame('OF-1', $order->fresh()->number);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
