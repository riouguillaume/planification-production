<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Http\Middleware\EnforceTwoFactor;
use App\Models\Person;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as RoutingRoute;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Fortify;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Double authentification obligatoire : critère 2 (E3, P4).
 */
class TwoFactorEnforcementTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    public function test_whitelist_is_limited_to_enrolment_password_confirmation_and_logout(): void
    {
        $this->assertSame([
            'two-factor.setup',
            'two-factor.enable',
            'two-factor.confirm',
            'two-factor.qr-code',
            'two-factor.secret-key',
            'password.confirm',
            'password.confirm.store',
            'password.confirmation',
            'logout',
        ], EnforceTwoFactor::ALLOWED_WITHOUT_TWO_FACTOR);
    }

    public function test_login_without_confirmed_totp_leads_to_enrolment(): void
    {
        $user = User::factory()->create();

        $this->submitPassword($user)->assertRedirect(route('two-factor.setup'));

        $this->assertAuthenticatedAs($user);
        // La connexion ne vaut pas confirmation (C5, révisée le 2026-12-22).
        $this->get(route('two-factor.setup'))->assertRedirect(route('password.confirm'));
        $this->confirmPassword()->assertRedirect(route('two-factor.setup'));
        $this->get(route('two-factor.setup'))->assertOk();
    }

    public function test_user_without_totp_is_redirected_from_every_other_page(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $checked = 0;

        foreach ($this->webGetRoutesWithoutParameters() as $route) {
            if (in_array($route->getName(), EnforceTwoFactor::ALLOWED_WITHOUT_TWO_FACTOR, true)) {
                continue;
            }

            $this->get('/'.ltrim($route->uri(), '/'))
                ->assertRedirect(route('two-factor.setup'));
            $checked++;
        }

        $this->assertGreaterThan(0, $checked);
    }

    public function test_user_without_totp_cannot_use_other_actions(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->put(route('user-password.update'), [
            'current_password' => UserFactory::PASSWORD,
            'password' => 'un-nouveau-mot-de-passe',
            'password_confirmation' => 'un-nouveau-mot-de-passe',
        ])->assertRedirect(route('two-factor.setup'));

        $this->post(route('two-factor.regenerate-recovery-codes'))
            ->assertRedirect(route('two-factor.setup'));

        $this->getJson(route('two-factor.recovery-codes'))->assertForbidden();
        $this->getJson('/')->assertForbidden();
    }

    /**
     * Le contrôle TOTP passe avant la liaison des paramètres de route : un
     * compte sans TOTP confirmé obtient la même réponse pour un identifiant
     * existant et un identifiant inexistant (pas d'oracle d'existence), sur
     * les routes du paramétrage (->missing()) et d'administration (404).
     */
    public function test_user_without_totp_cannot_probe_identifiers(): void
    {
        $admin = User::factory()->state(['role' => Role::SuperAdmin])->create();
        $this->actingAs($admin)->withSession(['auth.password_confirmed_at' => time()]);

        $person = Person::factory()->create();
        $routes = [
            ['settings.people.edit', $person->id],
            ['admin.accounts.show', $admin->id],
        ];

        foreach ($routes as [$name, $existing]) {
            foreach ([$existing, 999999] as $id) {
                $this->get(route($name, $id))->assertRedirect(route('two-factor.setup'));
                $this->getJson(route($name, $id))->assertForbidden();
            }
        }

        $this->assertModelExists($person);
    }

    /**
     * Même règle pour un compte qui ne peut plus se connecter : la session
     * est fermée avant toute recherche de l'identifiant.
     */
    public function test_inactive_account_cannot_probe_identifiers(): void
    {
        $person = Person::factory()->create();

        foreach ([$person->id, 999999] as $id) {
            $this->actingAs(User::factory()->withTwoFactor()->deactivated()->create())
                ->get(route('settings.people.edit', $id))
                ->assertRedirect(route('login'));
        }
    }

    public function test_user_without_totp_can_log_out(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post(route('logout'))->assertRedirect();

        $this->assertGuest();
    }

    public function test_guest_cannot_reach_the_enrolment_page(): void
    {
        $this->get(route('two-factor.setup'))->assertRedirect(route('login'));
    }

    public function test_enrolment_page_requires_a_password_confirmation(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('two-factor.setup'))->assertRedirect(route('password.confirm'));
        $this->get(route('password.confirm'))->assertOk();
    }

    public function test_complete_enrolment(): void
    {
        $user = User::factory()->create();

        $this->submitPassword($user)->assertRedirect(route('two-factor.setup'));

        // La connexion ne vaut pas confirmation (C5, révisée le 2026-12-22).
        $this->get(route('two-factor.setup'))->assertRedirect(route('password.confirm'));
        $this->confirmPassword()->assertRedirect(route('two-factor.setup'));

        $this->get(route('two-factor.setup'))
            ->assertOk()
            ->assertSee(route('two-factor.enable'), false);

        $this->from(route('two-factor.setup'))
            ->post(route('two-factor.enable'))
            ->assertRedirect(route('two-factor.setup'));

        $user->refresh();
        $this->assertNotNull($user->two_factor_secret);
        $this->assertNull($user->two_factor_confirmed_at);

        $this->get(route('two-factor.setup'))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertSee(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));

        // Tant que le TOTP n'est pas confirmé, l'application reste fermée.
        $this->get(route('planning.index'))->assertRedirect(route('two-factor.setup'));

        $this->from(route('two-factor.setup'))
            ->post(route('two-factor.confirm'), ['code' => $this->currentOtp($user)])
            ->assertRedirect(route('two-factor.setup'));

        $user->refresh();
        $this->assertTrue($user->hasConfirmedTwoFactor());

        $response = $this->get(route('two-factor.setup'))->assertOk();
        foreach ($user->recoveryCodes() as $code) {
            $response->assertSee($code);
        }

        $this->get(route('planning.index'))->assertOk();

        // Codes de secours remis une seule fois.
        $this->get(route('two-factor.setup'))->assertRedirect(route('planning.index'));
    }

    /**
     * Audit du 2026-12-22 (F1) : les codes de secours en cours ne se
     * relisent pas, même mot de passe confirmé ; ils restent valables.
     */
    public function test_enrolled_user_cannot_read_the_current_recovery_codes_again(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $codes = $user->recoveryCodes();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->getJson(route('two-factor.recovery-codes'))->assertForbidden()->assertDontSee($codes[0]);
        $this->get(route('two-factor.recovery-codes'))->assertForbidden()->assertDontSee($codes[0]);

        $this->assertSame($codes, $user->fresh()->recoveryCodes());
    }

    public function test_wrong_confirmation_code_keeps_the_account_restricted(): void
    {
        $user = User::factory()->create();

        $this->submitPassword($user);
        $this->confirmPassword();
        $this->from(route('two-factor.setup'))->post(route('two-factor.enable'));

        $this->from(route('two-factor.setup'))
            ->post(route('two-factor.confirm'), ['code' => '000000'])
            ->assertRedirect(route('two-factor.setup'))
            ->assertSessionHasErrorsIn('confirmTwoFactorAuthentication', 'code');

        $this->assertFalse($user->fresh()->hasConfirmedTwoFactor());
        $this->get(route('planning.index'))->assertRedirect(route('two-factor.setup'));
    }

    public function test_enrolled_user_cannot_disable_two_factor(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $secret = $user->two_factor_secret;

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->delete(route('two-factor.disable'))->assertForbidden();

        $user->refresh();
        $this->assertSame($secret, $user->two_factor_secret);
        $this->assertTrue($user->hasConfirmedTwoFactor());
    }

    public function test_enrolled_user_cannot_replace_nor_read_the_totp_secret(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $secret = $user->two_factor_secret;

        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post(route('two-factor.enable'), ['force' => true])->assertForbidden();
        $this->get(route('two-factor.qr-code'))->assertForbidden();
        $this->get(route('two-factor.secret-key'))->assertForbidden();

        $this->assertSame($secret, $user->fresh()->two_factor_secret);
    }

    public function test_enrolled_user_reaches_the_application(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->actingAs($user)->get(route('planning.index'))->assertOk();
        $this->withSession(['auth.password_confirmed_at' => time()])
            ->get(route('two-factor.setup'))
            ->assertRedirect(route('planning.index'));
    }

    /**
     * @return array<int, RoutingRoute>
     */
    private function webGetRoutesWithoutParameters(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn (RoutingRoute $route) => in_array('GET', $route->methods(), true)
                && in_array('web', $route->gatherMiddleware(), true)
                && $route->parameterNames() === [],
        ));
    }
}
