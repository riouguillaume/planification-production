<?php

namespace Tests\Feature\Installation;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\TwoFactorResetNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Commandes d'administration : app:create-super-admin (C1, critère 14) et
 * app:reset-two-factor (P5 bis, M3, M4).
 */
class ConsoleCommandsTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'mot-de-passe-saisi-masque';

    public function test_create_super_admin_command_creates_an_activated_super_admin(): void
    {
        $this->artisan('app:create-super-admin')
            ->expectsQuestion('Nom', 'Durand')
            ->expectsQuestion('Prénom', 'Marie')
            ->expectsQuestion('Adresse e-mail Microsoft 365', 'Marie.Durand@Example.com')
            ->expectsQuestion('Mot de passe (12 caractères minimum, différent de celui de Microsoft 365)', self::PASSWORD)
            ->expectsQuestion('Confirmation du mot de passe', self::PASSWORD)
            ->assertSuccessful();

        $account = User::query()->sole();
        $this->assertSame(Role::SuperAdmin, $account->role);
        $this->assertSame('marie.durand@example.com', $account->email);
        $this->assertTrue($account->isActivated());
        $this->assertTrue(Hash::check(self::PASSWORD, $account->password));
        $this->assertNull($account->two_factor_confirmed_at);

        $entry = AuditLog::query()->where('event', AuditEvent::UserCreated)->sole();
        $this->assertSame($account->id, $entry->target_user_id);
        $this->assertNull($entry->actor_id);
        $this->assertEquals(['role' => 'super_admin', 'source' => 'console'], $entry->metadata);
    }

    public function test_password_is_never_a_command_line_argument(): void
    {
        $definition = Artisan::all()['app:create-super-admin']->getDefinition();

        $this->assertSame([], $definition->getArguments());
        $this->assertSame([], array_filter(
            array_keys($definition->getOptions()),
            fn (string $name) => str_contains($name, 'password') || str_contains($name, 'mot'),
        ));
    }

    public function test_create_super_admin_command_validates_input(): void
    {
        User::factory()->create(['email' => 'pris@example.com']);

        $this->artisan('app:create-super-admin')
            ->expectsQuestion('Nom', 'Durand')
            ->expectsQuestion('Prénom', 'Marie')
            ->expectsQuestion('Adresse e-mail Microsoft 365', 'pris@example.com')
            ->expectsQuestion('Mot de passe (12 caractères minimum, différent de celui de Microsoft 365)', 'court')
            ->expectsQuestion('Confirmation du mot de passe', 'court')
            ->assertFailed();

        $this->assertSame(0, User::query()->where('role', Role::SuperAdmin)->count());
    }

    public function test_create_super_admin_command_refuses_non_interactive_mode(): void
    {
        $this->artisan('app:create-super-admin', ['--no-interaction' => true])->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    /**
     * P5 bis et M4 : comme la réinitialisation par un administrateur (R5),
     * mot de passe invalidé, lien envoyé, sessions fermées.
     */
    public function test_reset_two_factor_command_clears_totp_invalidates_password_and_closes_sessions(): void
    {
        Notification::fake();
        // L'e-mail part à la fin de la commande (DeferredNotifier, ADR 0006) :
        // envoi immédiat pendant le test.
        $this->withoutDefer();

        $account = User::factory()->superAdmin()->withTwoFactor()->create(['email' => 'chef@example.com']);
        $rememberToken = $account->getRememberToken();
        DB::table('sessions')->insert(['id' => 'session-a', 'user_id' => $account->id, 'payload' => '', 'last_activity' => now()->unix()]);

        $this->artisan('app:reset-two-factor', ['email' => 'Chef@Example.com'])
            ->expectsConfirmation(self::confirmation($account), 'yes')
            ->assertSuccessful();

        $account->refresh();
        $this->assertNull($account->two_factor_secret);
        $this->assertNull($account->two_factor_recovery_codes);
        $this->assertNull($account->two_factor_confirmed_at);
        $this->assertNull($account->password);
        $this->assertNotSame($rememberToken, $account->getRememberToken());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $account->id)->count());

        foreach ([AuditEvent::TwoFactorReset, AuditEvent::PasswordInvalidated] as $event) {
            $entry = AuditLog::query()->where('event', $event)->sole();
            $this->assertNull($entry->actor_id);
            $this->assertSame($account->id, $entry->target_user_id);
            $this->assertSame(['source' => 'console'], $entry->metadata);
        }

        // Le lien envoyé permet de choisir un nouveau mot de passe.
        $token = null;
        Notification::assertSentTo($account, TwoFactorResetNotification::class, function (TwoFactorResetNotification $notification) use ($account, &$token) {
            $token = basename((string) parse_url($notification->toMail($account)->actionUrl, PHP_URL_PATH));

            return true;
        });

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $account->email,
            'password' => 'un-nouveau-mot-de-passe-solide',
            'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('un-nouveau-mot-de-passe-solide', $account->fresh()->password));
    }

    public function test_reset_two_factor_command_refuses_a_deactivated_account(): void
    {
        Notification::fake();

        $account = User::factory()->withTwoFactor()->deactivated()->create(['email' => 'chef@example.com']);

        $this->artisan('app:reset-two-factor', ['email' => 'chef@example.com', '--force' => true])
            ->expectsOutput('Ce compte est désactivé.')
            ->assertFailed();

        $this->assertNotNull($account->fresh()->two_factor_confirmed_at);
        $this->assertNotNull($account->fresh()->password);
        Notification::assertNothingSent();
    }

    public function test_reset_two_factor_command_asks_for_confirmation(): void
    {
        $account = User::factory()->withTwoFactor()->create(['email' => 'chef@example.com']);

        $this->artisan('app:reset-two-factor', ['email' => 'chef@example.com'])
            ->expectsConfirmation(self::confirmation($account), 'no')
            ->assertFailed();

        $this->assertNotNull($account->fresh()->two_factor_confirmed_at);
        $this->assertSame(0, AuditLog::query()->count());
    }

    public function test_reset_two_factor_command_with_force_and_unknown_email(): void
    {
        Notification::fake();

        $account = User::factory()->withTwoFactor()->create(['email' => 'chef@example.com']);

        $this->artisan('app:reset-two-factor', ['email' => 'inconnu@example.com', '--force' => true])->assertFailed();
        $this->artisan('app:reset-two-factor', ['email' => 'chef@example.com', '--force' => true])->assertSuccessful();

        $this->assertNull($account->fresh()->two_factor_confirmed_at);
    }

    private static function confirmation(User $account): string
    {
        return "Réinitialiser la double authentification de {$account->fullName()} ({$account->email}), invalider son mot de passe et fermer ses sessions ?";
    }
}
