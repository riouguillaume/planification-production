<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Page d'arrivée (spécification 002, LC15, C-59) : la frise remplace
 * l'ancienne page d'accueil. Seule la destination par défaut change : une
 * page protégée demandée avant la connexion reste la destination.
 */
class LandingPageTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_login_without_requested_page_leads_to_the_planning(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);
        $this->submitTwoFactor(['code' => $this->currentOtp($user)])
            ->assertRedirect(route('planning.index'));
    }

    public function test_page_requested_before_login_remains_the_destination(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->get(route('settings.machines.index'))->assertRedirect(route('login'));

        $this->submitPassword($user);
        $this->submitTwoFactor(['code' => $this->currentOtp($user)])
            ->assertRedirect(route('settings.machines.index'));
    }

    public function test_after_totp_activation_the_application_link_leads_to_the_planning(): void
    {
        $user = User::factory()->create();

        $this->submitPassword($user)->assertRedirect(route('two-factor.setup'));
        $this->confirmPassword();
        $this->from(route('two-factor.setup'))->post(route('two-factor.enable'));
        $user->refresh();

        $this->from(route('two-factor.setup'))
            ->post(route('two-factor.confirm'), ['code' => $this->currentOtp($user)])
            ->assertRedirect(route('two-factor.setup'));

        $this->get(route('two-factor.setup'))
            ->assertOk()
            ->assertSee('<a href="'.route('planning.index').'" class="bouton bouton-principal w-full">Accéder à l\'application</a>', false);

        // Codes de secours déjà remis : la page d'enrôlement renvoie vers la frise.
        $this->get(route('two-factor.setup'))->assertRedirect(route('planning.index'));
    }

    public function test_root_redirects_a_connected_user_to_the_planning(): void
    {
        $this->actingAs(User::factory()->withTwoFactor()->create())
            ->get('/')
            ->assertRedirect(route('planning.index'));
    }

    public function test_root_redirects_a_guest_to_the_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_connected_user_on_the_login_page_is_sent_to_the_planning(): void
    {
        $this->actingAs(User::factory()->withTwoFactor()->create())
            ->get(route('login'))
            ->assertRedirect(route('planning.index'));
    }

    public function test_former_home_page_no_longer_exists(): void
    {
        $this->assertFalse(app('router')->has('dashboard'));
    }
}
