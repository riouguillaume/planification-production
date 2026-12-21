<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\LoginRateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Limitation des tentatives : critères 5 et 17 (C4), limite par IP (R2).
 */
class ThrottlingTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    public function test_sixth_failed_password_in_a_minute_is_refused_for_the_same_email_and_ip(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->submitPassword($user, 'mauvais-mot-de-passe')
                ->assertSessionHasErrors(['email' => trans('auth.failed')]);
        }

        // 6e tentative, même avec le bon mot de passe : refusée.
        $response = $this->submitPassword($user);
        $response->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('email'));
        $this->assertNull(session('login.id'));
        $this->assertGuest();
    }

    public function test_lock_is_temporary(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->submitPassword($user, 'mauvais-mot-de-passe');
        }

        $this->travel(61)->seconds();

        $this->submitPassword($user)->assertRedirect(route('two-factor.login'));
    }

    public function test_lock_on_an_email_does_not_affect_another_ip(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->submitPassword($user, 'mauvais-mot-de-passe', ip: '10.0.0.1');
        }

        $this->submitPassword($user, ip: '10.0.0.2')->assertRedirect(route('two-factor.login'));
    }

    public function test_unknown_email_is_throttled_like_a_known_one(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $this->from(route('login'))->post(route('login.store'), [
                'email' => 'inconnu@example.com',
                'password' => 'mauvais-mot-de-passe',
            ]);
        }

        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'inconnu@example.com',
            'password' => 'mauvais-mot-de-passe',
        ]);

        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('email'));
    }

    public function test_ip_is_locked_after_twenty_failures_on_any_accounts(): void
    {
        $this->assertSame(20, LoginRateLimiter::MAX_FAILURES_PER_IP);

        for ($i = 1; $i <= 20; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
                ->from(route('login'))
                ->post(route('login.store'), [
                    'email' => "inconnu{$i}@example.com",
                    'password' => 'mauvais-mot-de-passe',
                ])
                ->assertSessionHasErrors(['email' => trans('auth.failed')]);
        }

        $user = User::factory()->withTwoFactor()->create();

        // 21e tentative depuis la même IP, compte valide et bon mot de passe : refusée.
        $this->submitPassword($user, ip: '10.0.0.9');
        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('email'));
        $this->assertNull(session('login.id'));

        $this->flushSession();

        // Une autre adresse IP n'est pas concernée.
        $this->submitPassword($user, ip: '10.0.0.10')->assertRedirect(route('two-factor.login'));
    }

    public function test_successful_login_does_not_reset_the_ip_counter(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        for ($i = 1; $i <= 19; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
                ->from(route('login'))
                ->post(route('login.store'), ['email' => "inconnu{$i}@example.com", 'password' => 'mauvais-mot-de-passe']);
        }

        $this->submitPassword($user, ip: '10.0.0.9')->assertRedirect(route('two-factor.login'));
        $this->submitTwoFactor(['code' => $this->currentOtp($user)], ip: '10.0.0.9');
        $this->assertAuthenticatedAs($user);
        $this->post(route('logout'));

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
            ->from(route('login'))
            ->post(route('login.store'), ['email' => 'inconnu20@example.com', 'password' => 'mauvais-mot-de-passe']);

        $this->submitPassword($user, ip: '10.0.0.9');
        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('email'));
    }

    public function test_sixth_totp_attempt_in_a_minute_is_refused(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user)->assertRedirect(route('two-factor.login'));

        for ($i = 1; $i <= 5; $i++) {
            $this->submitTwoFactor(['code' => '000000'])->assertSessionHasErrors('code');
        }

        // 6e tentative, même avec un code valide : refusée.
        $this->submitTwoFactor(['code' => $this->currentOtp($user)])
            ->assertRedirect(route('two-factor.login'));
        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('code'));
        $this->assertGuest();
    }

    public function test_totp_lock_is_temporary(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user);

        for ($i = 1; $i <= 5; $i++) {
            $this->submitTwoFactor(['code' => '000000']);
        }

        $this->travel(61)->seconds();

        $this->submitTwoFactor(['code' => $this->currentOtp($user)])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }
}
