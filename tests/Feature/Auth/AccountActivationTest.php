<?php

namespace Tests\Feature\Auth;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ActivateAccountNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Activation de compte : critère 15 (C2), P2, P3, Q4.
 */
class AccountActivationTest extends TestCase
{
    use InteractsWithTwoFactor, ManagesAccounts, RefreshDatabase;

    private const PASSWORD = 'mon-mot-de-passe-distinct';

    private const INVALID_LINK = "Ce lien d'activation est invalide ou a expiré. Demandez-en un nouveau à un administrateur.";

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->admin = $this->accountWithRole(Role::Admin);
    }

    public function test_broker_is_configured_for_72_hours(): void
    {
        $this->assertSame(4320, config('auth.passwords.activations.expire'));
        $this->assertSame('account_activation_tokens', config('auth.passwords.activations.table'));
    }

    public function test_activation_page_asks_for_a_password_distinct_from_microsoft_365(): void
    {
        $this->get(route('account.activation', ['token' => 'abc', 'email' => 'claire@example.com']))
            ->assertOk()
            ->assertSee('Microsoft 365')
            ->assertSee('name="_token"', false)
            ->assertSee('name="password"', false);
    }

    public function test_link_activates_the_account_once_then_login_requires_totp_enrolment(): void
    {
        [$account, $token] = $this->createAccount();

        $this->activate($account, $token)
            ->assertRedirect(route('login'))
            ->assertSessionHasNoErrors();

        $account->refresh();
        $this->assertTrue($account->isActivated());
        $this->assertNotNull($account->password);
        $this->assertGuest();
        $this->assertDatabaseMissing('account_activation_tokens', ['email' => $account->email]);

        $entry = AuditLog::query()->where('event', AuditEvent::UserActivated)->sole();
        $this->assertSame($account->id, $entry->actor_id);
        $this->assertSame($account->id, $entry->target_user_id);

        // Usage unique.
        $this->flushSession();
        $this->activate($account, $token, 'un-autre-mot-de-passe-long')
            ->assertSessionHasErrors(['email' => self::INVALID_LINK]);

        // Connexion : enrôlement TOTP imposé.
        $this->flushSession();
        $this->submitPassword($account, self::PASSWORD)->assertRedirect(route('two-factor.setup'));
    }

    public function test_link_works_until_72_hours_and_is_refused_after(): void
    {
        [$account, $token] = $this->createAccount();

        $this->travel(72 * 60 - 1)->minutes();
        $this->activate($account, $token)->assertSessionHasNoErrors();
        $this->assertTrue($account->fresh()->isActivated());

        [$late, $lateToken] = $this->createAccount('tardif@example.com');
        $this->travel(72 * 60 + 1)->minutes();
        $this->flushSession();
        $this->activate($late, $lateToken)->assertSessionHasErrors(['email' => self::INVALID_LINK]);
        $this->assertFalse($late->fresh()->isActivated());
    }

    public function test_resending_the_link_invalidates_the_previous_one(): void
    {
        [$account, $firstToken] = $this->createAccount();

        $this->travel(2)->minutes();
        $this->actingAsConfirmed($this->admin)
            ->post(route('admin.accounts.activation-link.store', $account))
            ->assertSessionHasNoErrors();
        $secondToken = $this->tokenSentTo($account, ActivateAccountNotification::class);
        $this->assertNotSame($firstToken, $secondToken);

        Auth::forgetGuards();
        $this->flushSession();

        $this->activate($account, $firstToken)->assertSessionHasErrors(['email' => self::INVALID_LINK]);
        $this->flushSession();
        $this->activate($account, $secondToken)->assertSessionHasNoErrors();
        $this->assertTrue($account->fresh()->isActivated());
    }

    public function test_password_must_have_at_least_12_characters_and_be_confirmed(): void
    {
        [$account, $token] = $this->createAccount();

        $this->activate($account, $token, 'court-11car')->assertSessionHasErrors('password');
        $this->flushSession();
        $this->post(route('account.activation.store'), [
            'token' => $token,
            'email' => $account->email,
            'password' => self::PASSWORD,
            'password_confirmation' => 'autre-chose-que-le-mot',
        ])->assertSessionHasErrors('password');

        $this->assertFalse($account->fresh()->isActivated());
    }

    public function test_link_of_a_deactivated_account_is_refused(): void
    {
        [$account, $token] = $this->createAccount();
        $account->forceFill(['deactivated_at' => now()])->save();

        $this->activate($account, $token)->assertSessionHasErrors(['email' => self::INVALID_LINK]);
        $this->assertFalse($account->fresh()->isActivated());
    }

    public function test_a_password_reset_token_is_not_accepted_as_activation_token(): void
    {
        [$account] = $this->createAccount();
        $resetToken = app('auth.password')->broker('users')->createToken($account);

        $this->activate($account, $resetToken)->assertSessionHasErrors(['email' => self::INVALID_LINK]);
    }

    /**
     * @return array{User, string}
     */
    private function createAccount(string $email = 'claire.martin@example.com'): array
    {
        $this->actingAsConfirmed($this->admin)->post(route('admin.accounts.store'), [
            'last_name' => 'Martin',
            'first_name' => 'Claire',
            'email' => $email,
            'role' => Role::User->value,
        ])->assertSessionHasNoErrors();

        $account = User::query()->where('email', $email)->sole();
        $token = $this->tokenSentTo($account, ActivateAccountNotification::class);

        Auth::forgetGuards();
        $this->flushSession();

        return [$account, $token];
    }

    private function activate(User $account, string $token, string $password = self::PASSWORD): TestResponse
    {
        return $this->from(route('account.activation', ['token' => $token]))
            ->post(route('account.activation.store'), [
                'token' => $token,
                'email' => $account->email,
                'password' => $password,
                'password_confirmation' => $password,
            ]);
    }
}
