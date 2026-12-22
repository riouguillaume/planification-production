<?php

namespace Tests\Feature\Audit;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Providers\FortifyServiceProvider;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\TestCase;

/**
 * Journal des événements d'authentification : critère 8 (P10, Q4, Q5, R8, R9).
 * Les événements de gestion des comptes relèvent du lot 6.
 */
class AuthenticationAuditTest extends TestCase
{
    use InteractsWithTwoFactor, RefreshDatabase;

    private const WRONG_PASSWORD = 'un-mot-de-passe-errone';

    public function test_successful_login_is_recorded_with_ip_and_truncated_user_agent(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $longUserAgent = 'Mozilla/5.0 '.str_repeat('x', 400);

        $this->withHeader('User-Agent', $longUserAgent);
        $this->submitPassword($user, ip: '203.0.113.7');
        $this->submitTwoFactor(['code' => $this->currentOtp($user)], ip: '203.0.113.7');

        $log = $this->singleEntry(AuditEvent::LoginSucceeded);
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame($user->id, $log->target_user_id);
        $this->assertSame('203.0.113.7', $log->ip_address);
        $this->assertSame(Str::substr($longUserAgent, 0, 255), $log->user_agent);
        $this->assertNull($log->metadata);
    }

    public function test_reconnection_by_remember_cookie_is_a_prolonged_session_login(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user, remember: true);
        $cookie = $this->recallerCookie(
            $this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies()
        );

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())->get(route('planning.index'))->assertOk();

        $logins = AuditLog::query()->where('event', AuditEvent::LoginSucceeded)->orderBy('id')->get();
        $this->assertCount(2, $logins);
        $this->assertNull($logins[0]->metadata);
        $this->assertSame(['remembered' => true], $logins[1]->metadata);
        $this->assertSame($user->id, $logins[1]->target_user_id);
    }

    public function test_remember_cookie_of_a_deactivated_account_is_recorded_as_a_failure(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user, remember: true);
        $cookie = $this->recallerCookie(
            $this->submitTwoFactor(['code' => $this->currentOtp($user)])->headers->getCookies()
        );
        $user->forceFill(['deactivated_at' => now()])->save();

        $this->startNewBrowserSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())->get(route('planning.index'));

        $log = $this->singleEntry(AuditEvent::LoginFailed);
        $this->assertSame($user->id, $log->target_user_id);
        $this->assertSame(['reason' => 'inactive_account'], $log->metadata);
        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::LoginSucceeded)->count());
    }

    public function test_failed_password_on_a_known_account_targets_the_account(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->submitPassword($user, self::WRONG_PASSWORD);

        $log = $this->singleEntry(AuditEvent::LoginFailed);
        $this->assertNull($log->actor_id);
        $this->assertSame($user->id, $log->target_user_id);
        $this->assertSame(['reason' => 'password'], $log->metadata);
        $this->assertJournalDoesNotContain(self::WRONG_PASSWORD);
    }

    public function test_failed_login_on_an_unknown_address_does_not_record_the_address(): void
    {
        $this->from(route('login'))->post(route('login.store'), [
            'email' => 'adresse.inconnue@example.com',
            'password' => self::WRONG_PASSWORD,
        ]);

        $log = $this->singleEntry(AuditEvent::LoginFailed);
        $this->assertNull($log->actor_id);
        $this->assertNull($log->target_user_id);
        $this->assertJournalDoesNotContain('adresse.inconnue');
        $this->assertJournalDoesNotContain(self::WRONG_PASSWORD);
    }

    public function test_password_lockout_is_recorded(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        for ($i = 0; $i < 6; $i++) {
            $this->submitPassword($user, self::WRONG_PASSWORD);
        }

        $this->assertSame(5, AuditLog::query()->where('event', AuditEvent::LoginFailed)->count());
        $log = $this->singleEntry(AuditEvent::Lockout);
        $this->assertSame($user->id, $log->target_user_id);
        $this->assertSame(['reason' => 'password'], $log->metadata);
    }

    public function test_failed_two_factor_code_and_its_lockout_are_recorded(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->submitPassword($user);

        for ($i = 0; $i <= FortifyServiceProvider::TWO_FACTOR_ATTEMPTS_PER_MINUTE; $i++) {
            $this->submitTwoFactor(['code' => '000000']);
        }

        $failures = AuditLog::query()->where('event', AuditEvent::LoginFailed)->get();
        $this->assertCount(FortifyServiceProvider::TWO_FACTOR_ATTEMPTS_PER_MINUTE, $failures);
        $this->assertSame($user->id, $failures[0]->target_user_id);
        $this->assertSame(['reason' => 'two_factor'], $failures[0]->metadata);

        $lockout = $this->singleEntry(AuditEvent::Lockout);
        $this->assertSame($user->id, $lockout->target_user_id);
        $this->assertSame(['reason' => 'two_factor'], $lockout->metadata);
        $this->assertJournalDoesNotContain('000000');
    }

    public function test_recovery_code_use_is_recorded_without_the_code(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $recoveryCode = $user->recoveryCodes()[0];

        $this->submitPassword($user);
        $this->submitTwoFactor(['recovery_code' => $recoveryCode])->assertRedirect(route('planning.index'));

        $log = $this->singleEntry(AuditEvent::RecoveryCodeUsed);
        $this->assertSame($user->id, $log->actor_id);
        $this->assertNull($log->metadata);
        $this->singleEntry(AuditEvent::LoginSucceeded);
        $this->assertJournalDoesNotContain($recoveryCode);
    }

    public function test_two_factor_confirmation_is_recorded(): void
    {
        $user = User::factory()->create();

        $this->submitPassword($user);
        $this->confirmPassword();
        $this->from(route('two-factor.setup'))->post(route('two-factor.enable'));
        $user->refresh();
        $this->from(route('two-factor.setup'))
            ->post(route('two-factor.confirm'), ['code' => $this->currentOtp($user)]);

        $log = $this->singleEntry(AuditEvent::TwoFactorEnabled);
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame($user->id, $log->target_user_id);
        $this->assertJournalDoesNotContain(Fortify::currentEncrypter()->decrypt($user->two_factor_secret));
    }

    public function test_recovery_codes_regeneration_is_recorded(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()]);

        $this->post(route('two-factor.regenerate-recovery-codes'))->assertRedirect();

        $log = $this->singleEntry(AuditEvent::RecoveryCodesRegenerated);
        $this->assertSame($user->id, $log->actor_id);
        foreach ($user->fresh()->recoveryCodes() as $code) {
            $this->assertJournalDoesNotContain($code);
        }
    }

    public function test_own_password_change_is_recorded(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->actingAs($user);

        $this->put(route('user-password.update'), [
            'current_password' => UserFactory::PASSWORD,
            'password' => 'un-nouveau-mot-de-passe-solide',
            'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
        ])->assertSessionHasNoErrors();

        $log = $this->singleEntry(AuditEvent::PasswordChanged);
        $this->assertSame($user->id, $log->actor_id);
        $this->assertJournalDoesNotContain('un-nouveau-mot-de-passe-solide');
        $this->assertJournalDoesNotContain(UserFactory::PASSWORD);
    }

    public function test_password_reset_is_recorded_without_the_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->from(route('password.request'))->post(route('password.email'), ['email' => $user->email]);

        $token = null;
        Notification::assertSentTo($user, ResetPasswordNotification::class, function (ResetPasswordNotification $notification) use ($user, &$token) {
            $token = basename((string) parse_url($notification->toMail($user)->actionUrl, PHP_URL_PATH));

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'un-nouveau-mot-de-passe-solide',
            'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
        ])->assertSessionHasNoErrors();

        $log = $this->singleEntry(AuditEvent::PasswordReset);
        $this->assertSame($user->id, $log->target_user_id);
        $this->assertJournalDoesNotContain($token);
        $this->assertJournalDoesNotContain('un-nouveau-mot-de-passe-solide');
    }

    private function singleEntry(AuditEvent $event): AuditLog
    {
        $entries = AuditLog::query()->where('event', $event)->get();
        $this->assertCount(1, $entries, "Une seule entrée {$event->value} attendue.");

        return $entries->first();
    }

    /**
     * Aucune colonne d'aucune entrée du journal ne contient la valeur.
     */
    private function assertJournalDoesNotContain(string $value): void
    {
        $this->assertNotSame(0, AuditLog::query()->count());

        foreach (AuditLog::query()->get() as $log) {
            $this->assertStringNotContainsString($value, json_encode($log->getAttributes(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    }

    /**
     * Oublie l'utilisateur en mémoire et vide la session, comme un nouveau navigateur.
     */
    private function startNewBrowserSession(): void
    {
        Auth::forgetGuards();
        $this->app['session']->driver()->flush();
        $this->flushSession();
    }

    /**
     * @param  array<int, Cookie>  $cookies
     */
    private function recallerCookie(array $cookies): Cookie
    {
        $name = Auth::guard('web')->getRecallerName();

        foreach ($cookies as $cookie) {
            if ($cookie->getName() === $name) {
                return $cookie;
            }
        }

        $this->fail('Cookie « Rester connecté » absent.');
    }
}
