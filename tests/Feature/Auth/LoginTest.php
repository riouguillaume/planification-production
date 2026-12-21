<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Connexion par mot de passe : critères 3 et 7 (formulaire de connexion), P11.
 */
class LoginTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    public function test_login_page_is_displayed_with_remember_unchecked(): void
    {
        $response = $this->get(route('login'))->assertOk();

        $response->assertSee('name="remember"', false);
        $response->assertDontSee('checked', false);
        $response->assertSee('name="_token"', false);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_correct_password_with_two_factor_only_leads_to_the_challenge(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user)->assertRedirect(route('two-factor.login'));

        // Critère 3 : aucune session authentifiée tant que le code n'est pas fourni.
        $this->assertGuest();
        $this->get(route('planning.index'))->assertRedirect(route('login'));
    }

    /**
     * Critère 3 : après le seul mot de passe, aucune page ni donnée n'est
     * accessible, y compris le secret TOTP et les codes de secours.
     */
    public function test_password_step_alone_gives_access_to_no_data(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user)->assertRedirect(route('two-factor.login'));

        foreach (['planning.index', 'account.security', 'admin.accounts.index', 'admin.audit-log.index', 'two-factor.setup'] as $page) {
            $this->get(route($page))->assertRedirect(route('login'));
        }

        foreach (['two-factor.qr-code', 'two-factor.secret-key', 'two-factor.recovery-codes'] as $data) {
            $this->getJson(route($data))->assertUnauthorized();
        }

        $this->postJson(route('two-factor.regenerate-recovery-codes'))->assertUnauthorized();
        $this->assertGuest();
    }

    public function test_email_is_case_insensitive(): void
    {
        $user = User::factory()->withTwoFactor()->create(['email' => 'jean.dupont@damsteel.fr']);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'Jean.Dupont@Damsteel.FR',
            'password' => UserFactory::PASSWORD,
        ])->assertRedirect(route('two-factor.login'));
    }

    public function test_responses_are_identical_whether_the_account_exists_or_not(): void
    {
        $existing = User::factory()->withTwoFactor()->create();
        $notActivated = User::factory()->notActivated()->create();
        $deactivated = User::factory()->withTwoFactor()->deactivated()->create();

        $cases = [
            'compte inconnu' => ['email' => 'inconnu@example.com', 'password' => 'un-mot-de-passe-quelconque'],
            'mauvais mot de passe' => ['email' => $existing->email, 'password' => 'un-mot-de-passe-quelconque'],
            'compte non activé' => ['email' => $notActivated->email, 'password' => 'un-mot-de-passe-quelconque'],
            'compte désactivé, bon mot de passe' => ['email' => $deactivated->email, 'password' => UserFactory::PASSWORD],
        ];

        $observed = [];

        foreach ($cases as $label => $credentials) {
            $response = $this->from(route('login'))->post(route('login.store'), $credentials);

            $this->assertGuest();
            $observed[$label] = [
                'status' => $response->getStatusCode(),
                'location' => $response->headers->get('Location'),
                'errors' => $this->sessionErrors(),
            ];

            $this->flushSession();
        }

        $expected = [
            'status' => 302,
            'location' => route('login'),
            'errors' => ['email' => [trans('auth.failed')]],
        ];

        foreach ($observed as $label => $result) {
            $this->assertSame($expected, $result, $label);
        }
    }

    public function test_generic_message_is_in_french(): void
    {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inconnu@example.com',
            'password' => 'un-mot-de-passe-quelconque',
        ])->assertSessionHasErrors(['email' => 'Identifiants incorrects.']);
    }

    public function test_deactivated_account_with_correct_password_cannot_log_in(): void
    {
        $user = User::factory()->deactivated()->create();

        $this->submitPassword($user)->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_not_activated_account_cannot_log_in_even_with_empty_password(): void
    {
        $user = User::factory()->notActivated()->create();

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => '',
        ])->assertSessionHasErrors();

        $this->assertGuest();
    }
}
