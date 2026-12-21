<?php

namespace Tests\Feature\Auth;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\LoginRateLimiter;
use App\Services\TwoFactorAccountRateLimiter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Limitation des tentatives : critères 5 et 17 (C4), limite par IP (R2),
 * limite des codes TOTP par compte seul (D3, critère 24).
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

        $this->submitTwoFactor(['code' => $this->currentOtp($user)])->assertRedirect(route('planning.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_totp_is_locked_after_ten_failures_in_fifteen_minutes_whatever_the_ip(): void
    {
        $this->assertSame(10, TwoFactorAccountRateLimiter::MAX_FAILURES);
        $this->assertSame(900, TwoFactorAccountRateLimiter::DECAY_SECONDS);

        $user = User::factory()->withTwoFactor()->create();
        $this->submitPassword($user);

        // 10 échecs depuis 10 adresses différentes : la limite compte + IP n'est jamais atteinte.
        for ($i = 1; $i <= 10; $i++) {
            $this->submitTwoFactor(['code' => '000000'], ip: "10.0.1.{$i}")
                ->assertSessionHasErrors('code');
            $this->assertStringStartsNotWith('Trop de tentatives.', $this->sessionError('code'));
            $this->travel(60)->seconds();
        }

        // 11e tentative depuis une nouvelle adresse, avec un code valide : refusée.
        $this->submitTwoFactor(['code' => $this->currentOtp($user)], ip: '10.0.2.1')
            ->assertRedirect(route('two-factor.login'));
        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('code'));
        $this->assertGuest();

        $lockout = AuditLog::query()->where('event', AuditEvent::Lockout)->sole();
        $this->assertSame($user->id, $lockout->target_user_id);
        $this->assertNull($lockout->actor_id);
        $this->assertSame(['reason' => 'two_factor_account'], $lockout->metadata);
        $this->assertSame('10.0.2.1', $lockout->ip_address);
    }

    public function test_totp_account_lock_is_temporary(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->submitPassword($user);

        for ($i = 1; $i <= 10; $i++) {
            $this->submitTwoFactor(['code' => '000000'], ip: "10.0.1.{$i}");
        }

        $this->travel(TwoFactorAccountRateLimiter::DECAY_SECONDS + 1)->seconds();

        // Les 15 minutes écoulées, le code est de nouveau examiné (le défi
        // TOTP de la session reste en cours).
        $this->submitTwoFactor(['code' => $this->currentOtp($user)], ip: '10.0.2.1')->assertRedirect(route('planning.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_nine_totp_failures_do_not_lock_the_account(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->submitPassword($user);

        for ($i = 1; $i <= 9; $i++) {
            $this->submitTwoFactor(['code' => '000000'], ip: "10.0.1.{$i}");
        }

        $this->submitTwoFactor(['code' => $this->currentOtp($user)], ip: '10.0.2.1')->assertRedirect(route('planning.index'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_totp_account_lock_does_not_affect_another_account(): void
    {
        $locked = User::factory()->withTwoFactor()->create();
        $other = User::factory()->withTwoFactor()->create();

        $limiter = app(TwoFactorAccountRateLimiter::class);
        for ($i = 1; $i <= 10; $i++) {
            $limiter->recordFailure($locked);
        }

        $this->assertTrue($limiter->tooManyFailures($locked));
        $this->assertFalse($limiter->tooManyFailures($other));

        $this->submitPassword($other);
        $this->submitTwoFactor(['code' => $this->currentOtp($other)])->assertRedirect(route('planning.index'));
        $this->assertAuthenticatedAs($other);
    }

    /*
     * Journal : un blocage ne produit qu'une entrée par limiteur et par
     * fenêtre de blocage, quel que soit le nombre de requêtes refusées (A1).
     */

    public function test_repeated_refused_logins_record_a_single_lockout_per_window(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->submitPassword($user, 'mauvais-mot-de-passe');
        }

        for ($i = 1; $i <= 10; $i++) {
            $this->submitPassword($user, 'mauvais-mot-de-passe');
            $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('email'));
        }

        $this->assertSame(1, $this->lockoutCount());

        // Nouvelle fenêtre de blocage : nouvelle entrée.
        $this->travel(61)->seconds();
        for ($i = 1; $i <= 8; $i++) {
            $this->submitPassword($user, 'mauvais-mot-de-passe');
        }

        $this->assertSame(2, $this->lockoutCount());
    }

    public function test_repeated_refused_logins_from_a_locked_ip_record_a_single_lockout(): void
    {
        for ($i = 1; $i <= 30; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
                ->from(route('login'))
                ->post(route('login.store'), [
                    'email' => "inconnu{$i}@example.com",
                    'password' => 'mauvais-mot-de-passe',
                ]);
        }

        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('email'));
        $this->assertSame(1, $this->lockoutCount());
    }

    public function test_repeated_refused_totp_codes_record_a_single_lockout(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->submitPassword($user);

        for ($i = 1; $i <= 9; $i++) {
            $this->submitTwoFactor(['code' => '000000']);
        }

        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('code'));
        $this->assertSame(1, $this->lockoutCount());
    }

    public function test_repeated_refused_totp_codes_on_a_locked_account_record_a_single_lockout(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->submitPassword($user);

        for ($i = 1; $i <= 15; $i++) {
            $this->submitTwoFactor(['code' => '000000'], ip: "10.0.1.{$i}");
        }

        $this->assertStringStartsWith('Trop de tentatives.', $this->sessionError('code'));
        $this->assertSame(1, $this->lockoutCount());
        $this->assertSame(['reason' => 'two_factor_account'], AuditLog::query()->where('event', AuditEvent::Lockout)->sole()->metadata);
    }

    private function lockoutCount(): int
    {
        return AuditLog::query()->where('event', AuditEvent::Lockout)->count();
    }
}
