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
 * Protection des écritures sur les OF (spécification 002, lot C) : C-1
 * (écritures), CSRF, C-33 (limite des OF, indépendante du paramétrage).
 */
class ManufacturingOrderProtectionTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /**
     * @return list<array{string, string, array<string, mixed>}>
     */
    private function writeRequests(ManufacturingOrder $order): array
    {
        return [
            ['POST', route('planning.orders.store'), ['number' => 'OF-99']],
            ['PUT', route('planning.orders.update', $order), ['number' => 'OF-98', 'version' => 1]],
            ['POST', route('planning.orders.complete', $order), ['version' => 1]],
            ['DELETE', route('planning.orders.reopen', $order), ['version' => 1]],
            ['DELETE', route('planning.orders.destroy', $order), ['version' => 1]],
        ];
    }

    private function assertNothingChanged(ManufacturingOrder $order): void
    {
        $this->assertDatabaseCount('manufacturing_orders', 1);
        $fresh = $order->fresh();
        $this->assertSame('OF-1', $fresh->number);
        $this->assertSame(1, $fresh->version);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * C-1 : visiteur non connecté : 401 JSON (pas de redirection HTML).
     */
    public function test_c1_guest_writes_are_refused_with_401(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);

        foreach ($this->writeRequests($order) as [$method, $uri, $data]) {
            $this->json($method, $uri, $data)->assertUnauthorized()->assertJsonStructure(['message']);
        }

        $this->assertNothingChanged($order);
    }

    /**
     * C-1 : compte sans double authentification confirmée : 403 JSON, y
     * compris sur un OF inexistant (pas de 404 révélateur).
     */
    public function test_c1_account_without_totp_is_refused_with_403(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);
        $user = User::factory()->state(['role' => Role::User])->create();

        foreach ($this->writeRequests($order) as [$method, $uri, $data]) {
            $this->actingAs($user)->json($method, $uri, $data)->assertForbidden();
        }
        $this->actingAs($user)->putJson(route('planning.orders.update', 999999), ['number' => 'X', 'version' => 1])
            ->assertForbidden();

        $this->assertNothingChanged($order);
    }

    /**
     * Jeton CSRF absent : 419 JSON, rien d'enregistré (C-30 côté client).
     */
    public function test_writes_without_csrf_token_are_refused_with_419(): void
    {
        $this->enableCsrfProtection();
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);

        foreach ($this->writeRequests($order) as [$method, $uri, $data]) {
            $this->actingAs($this->accountWithRole(Role::User))->json($method, $uri, $data)
                ->assertStatus(419)
                ->assertJsonStructure(['message']);
        }

        $this->assertNothingChanged($order);
    }

    /**
     * Rend la protection CSRF active pendant les tests (le middleware
     * l'ignore d'office en test), comme Tests\Feature\Auth\SessionTest.
     */
    private function enableCsrfProtection(): void
    {
        $this->app->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
    }

    /**
     * C-33 : 60 écritures par minute et par utilisateur sur les OF ; la 61e
     * est refusée en français ; la consultation, les autres utilisateurs et
     * le paramétrage ne sont pas affectés.
     */
    public function test_c33_order_writes_are_limited_per_user_independently_of_settings(): void
    {
        $first = $this->accountWithRole(Role::User);
        $second = $this->accountWithRole(Role::User);

        for ($i = 1; $i <= AppServiceProvider::PLANNING_OF_WRITES_PER_MINUTE; $i++) {
            $this->actingAs($first)->postJson(route('planning.orders.store'), ['number' => "OF-{$i}"])->assertCreated();
        }

        $order = ManufacturingOrder::query()->firstOrFail();
        $this->actingAs($first)->postJson(route('planning.orders.store'), ['number' => 'OF-X'])
            ->assertTooManyRequests()
            ->assertJsonPath('message', AppServiceProvider::WRITES_THROTTLED_MESSAGE);
        $this->actingAs($first)->postJson(route('planning.orders.complete', $order), ['version' => 1])
            ->assertTooManyRequests();
        $this->assertDatabaseCount('manufacturing_orders', AppServiceProvider::PLANNING_OF_WRITES_PER_MINUTE);
        $this->assertNull($order->fresh()->completed_at);

        // Consultation non limitée ; paramétrage sur son propre compteur.
        $this->actingAs($first)->getJson(route('planning.window'))->assertOk();
        $this->actingAs($first)->getJson(route('planning.window.refresh'))->assertOk();
        $this->actingAs($first)->post(route('settings.machines.store'), ['name' => 'Tour'])
            ->assertRedirect(route('settings.machines.index'));

        // Un autre utilisateur n'est pas affecté.
        $this->actingAs($second)->postJson(route('planning.orders.store'), ['number' => 'OF-Y'])->assertCreated();

        // La minute écoulée, les écritures reprennent.
        $this->travel(61)->seconds();
        $this->actingAs($first)->postJson(route('planning.orders.store'), ['number' => 'OF-Z'])->assertCreated();
    }

    /**
     * C-33 : atteindre la limite du paramétrage n'empêche pas d'écrire sur
     * les OF.
     */
    public function test_c33_settings_limit_does_not_block_order_writes(): void
    {
        $user = $this->accountWithRole(Role::User);

        for ($i = 1; $i <= AppServiceProvider::SETTINGS_WRITES_PER_MINUTE; $i++) {
            $this->actingAs($user)->post(route('settings.machines.store'), ['name' => "Tour {$i}"]);
        }
        $this->actingAs($user)->post(route('settings.machines.store'), ['name' => 'Scie'])->assertTooManyRequests();

        $this->actingAs($user)->postJson(route('planning.orders.store'), ['number' => 'OF-1'])->assertCreated();
    }
}
