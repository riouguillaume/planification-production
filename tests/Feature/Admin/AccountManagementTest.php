<?php

namespace Tests\Feature\Admin;

use App\Actions\Accounts\DeactivateAccount;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\ActivateAccountNotification;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\TwoFactorResetNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Gestion des comptes : critères 6, 8 (événements de gestion), 22 ;
 * règles C9, R3, R5, R7, Q8, D1.
 */
class AccountManagementTest extends TestCase
{
    use InteractsWithTwoFactor, ManagesAccounts, RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->admin = $this->accountWithRole(Role::Admin);
    }

    public function test_creation_requires_last_name_first_name_unique_email_and_role(): void
    {
        $this->actingAsConfirmed($this->admin)
            ->post(route('admin.accounts.store'), [])
            ->assertSessionHasErrors(['last_name', 'first_name', 'email', 'role']);

        $existing = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($this->admin)
            ->post(route('admin.accounts.store'), [
                'last_name' => 'Martin',
                'first_name' => 'Claire',
                'email' => strtoupper($existing->email),
                'role' => Role::User->value,
            ])
            ->assertSessionHasErrors('email');

        $this->actingAsConfirmed($this->admin)
            ->post(route('admin.accounts.store'), [
                'last_name' => 'Martin',
                'first_name' => 'Claire',
                'email' => 'pas-une-adresse',
                'role' => 'chef',
            ])
            ->assertSessionHasErrors(['email', 'role']);
    }

    public function test_creation_asks_for_no_other_personal_data(): void
    {
        $page = $this->actingAsConfirmed($this->admin)->get(route('admin.accounts.create'))->assertOk();

        // Champs du formulaire de création seulement (hors en-tête et déconnexion).
        $action = preg_quote(route('admin.accounts.store'), '/');
        $this->assertSame(1, preg_match('/<form method="POST" action="'.$action.'">(.*?)<\/form>/s', $page->getContent(), $form));
        preg_match_all('/name="([^"]+)"/', $form[1], $matches);
        $this->assertEqualsCanonicalizing(['_token', 'last_name', 'first_name', 'email', 'role'], $matches[1]);

        // Un champ supplémentaire soumis est ignoré.
        $this->actingAsConfirmed($this->admin)->post(route('admin.accounts.store'), [
            'last_name' => 'Martin',
            'first_name' => 'Claire',
            'email' => 'Claire.Martin@Example.com',
            'role' => Role::User->value,
            'password' => 'un-mot-de-passe-impose',
            'activated_at' => now()->toDateTimeString(),
        ])->assertRedirect();

        $account = User::query()->where('email', 'claire.martin@example.com')->sole();
        $this->assertNull($account->password);
        $this->assertNull($account->activated_at);
        $this->assertNull($account->two_factor_secret);
    }

    public function test_created_account_is_not_activated_and_receives_an_activation_link(): void
    {
        $this->actingAsConfirmed($this->admin)->post(route('admin.accounts.store'), [
            'last_name' => 'Martin',
            'first_name' => 'Claire',
            'email' => 'claire.martin@example.com',
            'role' => Role::User->value,
        ])->assertRedirect();

        $account = User::query()->where('email', 'claire.martin@example.com')->sole();
        $this->assertFalse($account->isActivated());
        $this->assertSame(Role::User, $account->role);
        $this->assertDatabaseHas('account_activation_tokens', ['email' => $account->email]);

        Notification::assertSentTo($account, ActivateAccountNotification::class, function (ActivateAccountNotification $notification) use ($account) {
            $mail = $notification->toMail($account);

            return str_contains(implode(' ', $mail->introLines), 'Microsoft 365')
                && str_starts_with((string) $mail->actionUrl, url('/activate-account/'));
        });

        $entry = AuditLog::query()->where('event', AuditEvent::UserCreated)->sole();
        $this->assertSame($this->admin->id, $entry->actor_id);
        $this->assertSame($account->id, $entry->target_user_id);
        $this->assertSame(['role' => 'user'], $entry->metadata);
    }

    public function test_update_of_name_first_name_and_email_is_journaled(): void
    {
        $account = User::factory()->notActivated()->create(['email' => 'ancien@example.com']);
        DB::table('account_activation_tokens')->insert(['email' => 'ancien@example.com', 'token' => 'x', 'created_at' => now()]);

        $this->actingAsConfirmed($this->admin)->put(route('admin.accounts.update', $account), [
            'last_name' => 'Durand',
            'first_name' => $account->first_name,
            'email' => 'Nouveau@Example.com',
        ])->assertRedirect(route('admin.accounts.show', $account));

        $account->refresh();
        $this->assertSame('Durand', $account->last_name);
        $this->assertSame('nouveau@example.com', $account->email);
        $this->assertDatabaseMissing('account_activation_tokens', ['email' => 'ancien@example.com']);

        $entry = AuditLog::query()->where('event', AuditEvent::UserUpdated)->sole();
        $this->assertSame($this->admin->id, $entry->actor_id);
        $this->assertSame(['fields' => 'email,last_name'], $entry->metadata);
    }

    public function test_update_refuses_an_email_used_by_another_account(): void
    {
        $account = $this->accountWithRole(Role::User);
        $other = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($this->admin)->put(route('admin.accounts.update', $account), [
            'last_name' => $account->last_name,
            'first_name' => $account->first_name,
            'email' => $other->email,
        ])->assertSessionHasErrors('email');

        // Sa propre adresse reste acceptée.
        $this->actingAsConfirmed($this->admin)->put(route('admin.accounts.update', $account), [
            'last_name' => 'Durand',
            'first_name' => $account->first_name,
            'email' => $account->email,
        ])->assertSessionHasNoErrors();
    }

    public function test_deactivation_blocks_login_closes_sessions_and_is_journaled(): void
    {
        $account = $this->accountWithRole(Role::User);
        $rememberToken = $account->getRememberToken();
        DB::table('sessions')->insert([
            ['id' => 'session-a', 'user_id' => $account->id, 'payload' => '', 'last_activity' => now()->unix()],
            ['id' => 'session-b', 'user_id' => $account->id, 'payload' => '', 'last_activity' => now()->unix()],
            ['id' => 'session-autre', 'user_id' => $this->admin->id, 'payload' => '', 'last_activity' => now()->unix()],
        ]);
        DB::table('password_reset_tokens')->insert(['email' => $account->email, 'token' => 'x', 'created_at' => now()]);

        $this->actingAsConfirmed($this->admin)
            ->post(route('admin.accounts.deactivate', $account))
            ->assertRedirect(route('admin.accounts.show', $account));

        $account->refresh();
        $this->assertFalse($account->isActive());
        $this->assertSame($this->admin->id, $account->deactivated_by);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $account->id)->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $this->admin->id)->count());
        $this->assertNotSame($rememberToken, $account->getRememberToken());
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $account->email]);

        $entry = AuditLog::query()->where('event', AuditEvent::UserDeactivated)->sole();
        $this->assertSame($this->admin->id, $entry->actor_id);
        $this->assertSame($account->id, $entry->target_user_id);

        // Le compte ne peut plus se connecter.
        Auth::forgetGuards();
        $this->flushSession();
        $this->submitPassword($account)->assertSessionHasErrors(['email' => trans('auth.failed')]);
        $this->assertGuest();
    }

    public function test_remember_cookie_is_rejected_after_deactivation(): void
    {
        $account = $this->accountWithRole(Role::User);

        $this->submitPassword($account, remember: true);
        $response = $this->submitTwoFactor(['code' => $this->currentOtp($account)]);
        $cookie = collect($response->headers->getCookies())
            ->first(fn ($cookie) => $cookie->getName() === Auth::guard('web')->getRecallerName());
        $this->assertNotNull($cookie);

        app(DeactivateAccount::class)($account, $this->admin);

        Auth::forgetGuards();
        $this->flushSession();
        $this->withUnencryptedCookie($cookie->getName(), $cookie->getValue())
            ->get(route('planning.index'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_deactivating_an_already_deactivated_account_is_refused_with_a_message(): void
    {
        $account = User::factory()->withTwoFactor()->deactivated()->create();

        $this->actingAsConfirmed($this->admin)
            ->from(route('admin.accounts.show', $account))
            ->post(route('admin.accounts.deactivate', $account))
            ->assertRedirect(route('admin.accounts.show', $account))
            ->assertSessionHasErrors(['account' => 'Ce compte est déjà désactivé.']);
    }

    public function test_reactivation_is_journaled_and_restores_login(): void
    {
        $account = User::factory()->withTwoFactor()->deactivated()->create(['deactivated_by' => $this->admin->id]);

        $this->actingAsConfirmed($this->admin)
            ->delete(route('admin.accounts.reactivate', $account))
            ->assertRedirect(route('admin.accounts.show', $account))
            ->assertSessionHasNoErrors();

        $account->refresh();
        $this->assertTrue($account->isActive());
        $this->assertNull($account->deactivated_by);

        $entry = AuditLog::query()->where('event', AuditEvent::UserReactivated)->sole();
        $this->assertSame($this->admin->id, $entry->actor_id);
        $this->assertSame($account->id, $entry->target_user_id);

        Auth::forgetGuards();
        $this->flushSession();
        $this->submitPassword($account)->assertRedirect(route('two-factor.login'));
    }

    public function test_anonymized_account_cannot_be_reactivated(): void
    {
        $account = User::factory()->withTwoFactor()->deactivated()->create(['anonymized_at' => now()]);

        $this->actingAsConfirmed($this->admin)
            ->from(route('admin.accounts.show', $account))
            ->delete(route('admin.accounts.reactivate', $account))
            ->assertSessionHasErrors(['account' => 'Ce compte a été anonymisé et ne peut pas être réactivé. Créez un nouveau compte.']);

        $this->assertFalse($account->fresh()->isActive());
        $this->assertSame(0, AuditLog::query()->where('event', AuditEvent::UserReactivated)->count());
    }

    public function test_anonymized_account_cannot_be_edited(): void
    {
        $account = User::factory()->withTwoFactor()->deactivated()->create([
            'last_name' => 'Anonymisé',
            'first_name' => 'Compte',
            'anonymized_at' => now(),
        ]);
        $anonymizedEmail = $account->email;

        $this->actingAsConfirmed($this->admin)
            ->from(route('admin.accounts.edit', $account))
            ->put(route('admin.accounts.update', $account), [
                'last_name' => 'Dupont',
                'first_name' => 'Jean',
                'email' => 'jean.dupont@example.com',
            ])
            ->assertSessionHasErrors(['account' => 'Ce compte a été anonymisé : ses données ne peuvent plus être modifiées. Créez un nouveau compte si nécessaire.']);

        $account->refresh();
        $this->assertSame('Anonymisé', $account->last_name);
        $this->assertSame($anonymizedEmail, $account->email);
        $this->assertSame(0, AuditLog::query()->where('event', AuditEvent::UserUpdated)->count());
    }

    public function test_two_factor_reset_invalidates_password_closes_sessions_and_sends_a_link(): void
    {
        $account = $this->accountWithRole(Role::User);
        DB::table('sessions')->insert(['id' => 'session-a', 'user_id' => $account->id, 'payload' => '', 'last_activity' => now()->unix()]);

        $this->actingAsConfirmed($this->admin)
            ->post(route('admin.accounts.two-factor.reset', $account))
            ->assertRedirect(route('admin.accounts.show', $account))
            ->assertSessionHasNoErrors();

        $account->refresh();
        $this->assertNull($account->two_factor_secret);
        $this->assertNull($account->two_factor_recovery_codes);
        $this->assertNull($account->two_factor_confirmed_at);
        $this->assertNull($account->password);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $account->id)->count());

        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::TwoFactorReset)->where('target_user_id', $account->id)->count());
        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::PasswordInvalidated)->where('target_user_id', $account->id)->count());

        // L'ancien mot de passe ne fonctionne plus.
        Auth::forgetGuards();
        $this->flushSession();
        $this->submitPassword($account)->assertSessionHasErrors(['email' => trans('auth.failed')]);

        // Le lien reçu permet de choisir un nouveau mot de passe, puis la
        // connexion impose de reconfigurer le TOTP.
        $token = $this->tokenSentTo($account, TwoFactorResetNotification::class);
        $this->flushSession();
        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $account->email,
            'password' => 'un-nouveau-mot-de-passe-solide',
            'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
        ])->assertSessionHasNoErrors();

        $this->flushSession();
        $this->submitPassword($account, 'un-nouveau-mot-de-passe-solide')->assertRedirect(route('two-factor.setup'));
    }

    public function test_account_with_invalidated_password_can_use_forgot_password(): void
    {
        $account = $this->accountWithRole(Role::User);
        $this->actingAsConfirmed($this->admin)->post(route('admin.accounts.two-factor.reset', $account));

        Auth::forgetGuards();
        $this->flushSession();
        $this->travel(2)->minutes();

        $this->post(route('password.email'), ['email' => $account->email]);

        Notification::assertSentTo($account, ResetPasswordNotification::class);
    }

    public function test_admin_closes_the_sessions_of_an_account(): void
    {
        $account = $this->accountWithRole(Role::User);
        $rememberToken = $account->getRememberToken();
        DB::table('sessions')->insert(['id' => 'session-a', 'user_id' => $account->id, 'payload' => '', 'last_activity' => now()->unix()]);

        $this->actingAsConfirmed($this->admin)
            ->delete(route('admin.accounts.sessions.destroy', $account))
            ->assertRedirect(route('admin.accounts.show', $account));

        $this->assertSame(0, DB::table('sessions')->where('user_id', $account->id)->count());
        $this->assertNotSame($rememberToken, $account->fresh()->getRememberToken());
        $this->assertTrue($account->fresh()->isActive());

        $entry = AuditLog::query()->where('event', AuditEvent::SessionsClosed)->sole();
        $this->assertSame($this->admin->id, $entry->actor_id);
        $this->assertSame($account->id, $entry->target_user_id);
        $this->assertSame(['scope' => 'all'], $entry->metadata);
    }

    public function test_resend_activation_link_is_journaled_and_refused_for_an_activated_account(): void
    {
        $pending = User::factory()->notActivated()->create();

        $this->actingAsConfirmed($this->admin)
            ->post(route('admin.accounts.activation-link.store', $pending))
            ->assertSessionHasNoErrors();

        Notification::assertSentTo($pending, ActivateAccountNotification::class);
        $entry = AuditLog::query()->where('event', AuditEvent::ActivationLinkResent)->sole();
        $this->assertSame($this->admin->id, $entry->actor_id);
        $this->assertSame($pending->id, $entry->target_user_id);

        // Second renvoi dans la minute : refusé avec un message explicite.
        $this->actingAsConfirmed($this->admin)
            ->from(route('admin.accounts.show', $pending))
            ->post(route('admin.accounts.activation-link.store', $pending))
            ->assertSessionHasErrors(['account' => "Un lien d'activation vient d'être envoyé à ce compte. Réessayez dans une minute."]);

        $activated = $this->accountWithRole(Role::User);
        $this->actingAsConfirmed($this->admin)
            ->from(route('admin.accounts.show', $activated))
            ->post(route('admin.accounts.activation-link.store', $activated))
            ->assertSessionHasErrors('account');
        Notification::assertNotSentTo($activated, ActivateAccountNotification::class);
    }

    public function test_show_page_displays_the_account(): void
    {
        $account = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($this->admin)
            ->get(route('admin.accounts.show', $account))
            ->assertOk()
            ->assertSee($account->email)
            ->assertSee('Utilisateur');

        $this->actingAsConfirmed($this->admin)
            ->get(route('admin.accounts.index'))
            ->assertOk()
            ->assertSee($account->email);
    }
}
