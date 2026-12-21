<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Étape TOTP de la connexion : critères 3 et 4.
 */
class TwoFactorChallengeTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    public function test_challenge_page_requires_a_password_step(): void
    {
        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_challenge_page_is_displayed_after_the_password(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);

        $this->get(route('two-factor.login'))
            ->assertOk()
            ->assertSee('name="code"', false)
            ->assertSee('name="recovery_code"', false);
    }

    public function test_valid_totp_code_opens_the_session(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);
        $this->submitTwoFactor(['code' => $this->currentOtp($user)])->assertRedirect(route('planning.index'));

        $this->assertAuthenticatedAs($user);
        $this->get(route('planning.index'))->assertOk();
    }

    public function test_invalid_totp_code_gives_no_access(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);
        $this->submitTwoFactor(['code' => '000000'])
            ->assertRedirect(route('two-factor.login'))
            ->assertSessionHasErrors('code');

        // Critère 3 : mot de passe correct sans code valide, aucun accès.
        $this->assertGuest();
        $this->get(route('planning.index'))->assertRedirect(route('login'));
    }

    public function test_a_recovery_code_works_only_once(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $recoveryCode = $user->recoveryCodes()[0];

        $this->submitPassword($user);
        $this->submitTwoFactor(['recovery_code' => $recoveryCode])->assertRedirect(route('planning.index'));
        $this->assertAuthenticatedAs($user);

        $this->assertNotContains($recoveryCode, $user->fresh()->recoveryCodes());
        $this->assertCount(8, $user->fresh()->recoveryCodes());

        $this->post(route('logout'));
        $this->assertGuest();

        $this->submitPassword($user);
        $this->submitTwoFactor(['recovery_code' => $recoveryCode])
            ->assertSessionHasErrors('recovery_code');

        $this->assertGuest();
    }
}
