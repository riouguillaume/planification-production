<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Protection des écritures d'opérations (spécification 002, lot D) : D-17
 * (visiteur non connecté, compte sans double authentification), CSRF, D-13
 * (limite propre aux opérations, indépendante des trois autres).
 */
class OperationProtectionTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private const MONDAY = 19726;

    private ManufacturingOrder $order;

    private OperationType $type;

    private Operation $operation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);
        $this->type = OperationType::factory()->create();
        $this->operation = Operation::factory()->for($this->order)->for($this->type)
            ->between(self::MONDAY, self::MONDAY + 2)->create();
    }

    /**
     * @return list<array{string, string, array<string, mixed>}>
     */
    private function writeRequests(): array
    {
        return [
            ['POST', route('planning.operations.store'), [
                'manufacturing_order_id' => $this->order->id, 'operation_type_id' => $this->type->id, 'start' => self::MONDAY,
            ]],
            ['PUT', route('planning.operations.update', $this->operation), ['start' => self::MONDAY, 'end' => self::MONDAY + 5, 'version' => 1]],
            ['DELETE', route('planning.operations.destroy', $this->operation), ['version' => 1]],
        ];
    }

    private function assertNothingChanged(): void
    {
        $this->assertDatabaseCount('operations', 1);
        $fresh = $this->operation->fresh();
        $this->assertSame([self::MONDAY + 2, 1], [$fresh->end_half_day, $fresh->version]);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * D-17, C-1 : visiteur non connecté : 401 JSON.
     */
    public function test_d17_guest_writes_are_refused_with_401(): void
    {
        foreach ($this->writeRequests() as [$method, $uri, $data]) {
            $this->json($method, $uri, $data)->assertUnauthorized()->assertJsonStructure(['message']);
        }

        $this->assertNothingChanged();
    }

    /**
     * Compte sans double authentification confirmée : 403 JSON, y compris
     * sur une opération inexistante (pas de 404 révélateur).
     */
    public function test_account_without_totp_is_refused_with_403(): void
    {
        $user = User::factory()->state(['role' => Role::User])->create();

        foreach ($this->writeRequests() as [$method, $uri, $data]) {
            $this->actingAs($user)->json($method, $uri, $data)->assertForbidden();
        }
        $this->actingAs($user)->deleteJson(route('planning.operations.destroy', 999999), ['version' => 1])
            ->assertForbidden();

        $this->assertNothingChanged();
    }

    /**
     * Jeton CSRF absent : 419 JSON, rien d'enregistré.
     */
    public function test_writes_without_csrf_token_are_refused_with_419(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });

        foreach ($this->writeRequests() as [$method, $uri, $data]) {
            $this->actingAs($this->accountWithRole(Role::User))->json($method, $uri, $data)
                ->assertStatus(419)
                ->assertJsonStructure(['message']);
        }

        $this->assertNothingChanged();
    }

    /**
     * D-13, LD10 : 300 écritures d'opérations par minute et par
     * utilisateur ; la 301e est refusée en français ; les OF, l'ordre des
     * lignes, le paramétrage et les autres utilisateurs ne sont pas
     * affectés.
     */
    public function test_d13_operation_writes_are_limited_per_user_independently(): void
    {
        $first = $this->accountWithRole(Role::User);
        $second = $this->accountWithRole(Role::User);
        $other = ManufacturingOrder::factory()->create(['number' => 'OF-2']);

        for ($i = 0; $i < AppServiceProvider::PLANNING_OPERATION_WRITES_PER_MINUTE; $i++) {
            $this->actingAs($first)
                ->putJson(route('planning.operations.update', $this->operation), [
                    'start' => self::MONDAY, 'end' => self::MONDAY + 3 + ($i % 2), 'version' => $i + 1,
                ])
                ->assertOk();
        }

        $this->actingAs($first)->deleteJson(route('planning.operations.destroy', $this->operation), ['version' => 301])
            ->assertTooManyRequests()
            ->assertJsonPath('message', AppServiceProvider::WRITES_THROTTLED_MESSAGE);
        $this->assertModelExists($this->operation);

        // Compteurs indépendants : OF, ordre des lignes, paramétrage.
        $this->actingAs($first)->postJson(route('planning.orders.store'), ['number' => 'OF-3'])->assertCreated();
        $this->actingAs($first)->putJson(route('planning.orders.move', $other), ['anchor_id' => $this->order->id, 'placement' => 'before'])
            ->assertOk();
        $this->actingAs($first)->post(route('settings.machines.store'), ['name' => 'Tour'])
            ->assertRedirect(route('settings.machines.index'));
        $this->actingAs($first)->getJson(route('planning.window'))->assertOk();

        // Un autre utilisateur n'est pas affecté.
        $this->actingAs($second)->deleteJson(route('planning.operations.destroy', $this->operation), ['version' => 301])
            ->assertOk();
    }

    /**
     * D-13 : atteindre la limite des OF n'empêche pas d'écrire des
     * opérations.
     */
    public function test_d13_order_limit_does_not_block_operation_writes(): void
    {
        $user = $this->accountWithRole(Role::User);

        for ($i = 1; $i <= AppServiceProvider::PLANNING_OF_WRITES_PER_MINUTE; $i++) {
            $this->actingAs($user)->postJson(route('planning.orders.store'), ['number' => "OF-X{$i}"])->assertCreated();
        }
        $this->actingAs($user)->postJson(route('planning.orders.store'), ['number' => 'OF-Y'])->assertTooManyRequests();

        $this->actingAs($user)->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $this->order->id, 'operation_type_id' => $this->type->id, 'start' => self::MONDAY,
        ])->assertCreated();
    }
}
