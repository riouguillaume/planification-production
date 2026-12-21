<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use App\Models\ManufacturingOrder;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Protection des écritures de l'ordre des lignes (spécification 002,
 * lot C) : C-1 (écritures), CSRF, C-33 (300 déplacements par minute,
 * compteur indépendant des OF et du paramétrage).
 */
class ManufacturingOrderOrderingProtectionTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private ManufacturingOrder $first;

    private ManufacturingOrder $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->first = ManufacturingOrder::factory()->create(['number' => 'OF-9', 'position' => 1024]);
        $this->second = ManufacturingOrder::factory()->create(['number' => 'OF-1', 'position' => 2048]);
    }

    /**
     * @return list<array{string, string, array<string, mixed>}>
     */
    private function writeRequests(): array
    {
        return [
            ['PUT', route('planning.orders.move', $this->second), ['anchor_id' => $this->first->id, 'placement' => 'before']],
            ['POST', route('planning.order.reset'), []],
        ];
    }

    private function assertNothingChanged(): void
    {
        $this->assertSame(
            ['OF-9' => 1024, 'OF-1' => 2048],
            ManufacturingOrder::query()->inDisplayOrder()->pluck('position', 'number')->all(),
        );
    }

    /**
     * C-1 : visiteur non connecté : 401 JSON.
     */
    public function test_c1_guest_order_writes_are_refused_with_401(): void
    {
        foreach ($this->writeRequests() as [$method, $uri, $data]) {
            $this->json($method, $uri, $data)->assertUnauthorized()->assertJsonStructure(['message']);
        }

        $this->assertNothingChanged();
    }

    /**
     * C-1 : compte sans double authentification confirmée : 403 JSON, y
     * compris sur un OF inexistant.
     */
    public function test_c1_account_without_totp_is_refused_with_403(): void
    {
        $user = User::factory()->state(['role' => Role::User])->create();

        foreach ($this->writeRequests() as [$method, $uri, $data]) {
            $this->actingAs($user)->json($method, $uri, $data)->assertForbidden();
        }
        $this->actingAs($user)
            ->putJson(route('planning.orders.move', 999999), ['anchor_id' => $this->first->id, 'placement' => 'before'])
            ->assertForbidden();

        $this->assertNothingChanged();
    }

    /**
     * Jeton CSRF absent : 419 JSON, rien n'est modifié.
     */
    public function test_order_writes_without_csrf_token_are_refused_with_419(): void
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
     * Tous les rôles peuvent réordonner (G1).
     */
    public function test_every_role_can_reorder(): void
    {
        foreach (Role::cases() as $role) {
            $this->actingAs($this->accountWithRole($role))->postJson(route('planning.order.reset'))->assertOk();
        }
    }

    /**
     * C-33 : 300 déplacements par minute et par utilisateur ; le 301e est
     * refusé en français et rien n'est modifié ; les écritures sur les OF,
     * les autres utilisateurs et la consultation ne sont pas affectés.
     */
    public function test_c33_order_writes_are_limited_to_300_per_minute_independently(): void
    {
        $user = $this->accountWithRole(Role::User);
        $other = $this->accountWithRole(Role::User);

        for ($i = 1; $i <= AppServiceProvider::PLANNING_ORDER_WRITES_PER_MINUTE; $i++) {
            $this->actingAs($user)->postJson(route('planning.order.reset'))->assertOk();
        }
        $this->assertSame(['OF-1', 'OF-9'], ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all());

        $this->actingAs($user)
            ->putJson(route('planning.orders.move', $this->first), ['anchor_id' => $this->second->id, 'placement' => 'before'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', AppServiceProvider::WRITES_THROTTLED_MESSAGE);
        $this->actingAs($user)->postJson(route('planning.order.reset'))->assertTooManyRequests();
        $this->assertSame(['OF-1', 'OF-9'], ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all());

        // Écritures sur les OF et consultation : compteurs propres ou non limitées.
        $this->actingAs($user)->postJson(route('planning.orders.store'), ['number' => 'OF-50'])->assertCreated();
        $this->actingAs($user)->getJson(route('planning.window'))->assertOk();

        // Un autre utilisateur n'est pas affecté.
        $this->actingAs($other)
            ->putJson(route('planning.orders.move', $this->first), ['anchor_id' => $this->second->id, 'placement' => 'before'])
            ->assertOk();

        // La minute écoulée, les déplacements reprennent.
        $this->travel(61)->seconds();
        $this->actingAs($user)->postJson(route('planning.order.reset'))->assertOk();
    }

    /**
     * C-33 : atteindre la limite des OF n'empêche pas de déplacer des
     * lignes.
     */
    public function test_c33_order_of_writes_limit_does_not_block_moves(): void
    {
        $user = $this->accountWithRole(Role::User);

        for ($i = 1; $i <= AppServiceProvider::PLANNING_OF_WRITES_PER_MINUTE; $i++) {
            $this->actingAs($user)->postJson(route('planning.orders.store'), ['number' => "OF-X{$i}"])->assertCreated();
        }
        $this->actingAs($user)->postJson(route('planning.orders.store'), ['number' => 'OF-Y'])->assertTooManyRequests();

        $this->actingAs($user)
            ->putJson(route('planning.orders.move', $this->second), ['anchor_id' => $this->first->id, 'placement' => 'before'])
            ->assertOk();
    }
}
