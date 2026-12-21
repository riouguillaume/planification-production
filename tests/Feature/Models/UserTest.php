<?php

namespace Tests\Feature\Models;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_is_stored_in_lowercase(): void
    {
        $user = User::factory()->create(['email' => '  Jean.Dupont@Damsteel.FR ']);

        $this->assertSame('jean.dupont@damsteel.fr', $user->fresh()->email);
    }

    public function test_role_and_dates_are_not_mass_assignable(): void
    {
        $user = new User([
            'last_name' => 'Dupont',
            'first_name' => 'Jean',
            'email' => 'jean@example.com',
            'role' => 'super_admin',
            'activated_at' => now(),
            'deactivated_at' => now(),
            'two_factor_confirmed_at' => now(),
        ]);

        $this->assertNull($user->role);
        $this->assertNull($user->activated_at);
        $this->assertNull($user->deactivated_at);
        $this->assertNull($user->two_factor_confirmed_at);
    }

    public function test_role_is_cast_to_the_enum(): void
    {
        $user = User::factory()->admin()->create();

        $this->assertSame(Role::Admin, $user->fresh()->role);
    }

    public function test_database_rejects_an_unknown_role(): void
    {
        $user = User::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('users')->where('id', $user->id)->update(['role' => 'root']);
    }

    public function test_secrets_are_hidden_from_serialization(): void
    {
        $array = User::factory()->withTwoFactor()->create()->toArray();

        foreach (['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'] as $secret) {
            $this->assertArrayNotHasKey($secret, $array);
        }
    }

    public function test_state_helpers(): void
    {
        $active = User::factory()->create();
        $this->assertTrue($active->isActivated());
        $this->assertTrue($active->isActive());
        $this->assertTrue($active->canAuthenticate());
        $this->assertFalse($active->hasConfirmedTwoFactor());
        $this->assertFalse($active->isSuperAdmin());

        $pending = User::factory()->notActivated()->create();
        $this->assertFalse($pending->isActivated());
        $this->assertFalse($pending->canAuthenticate());

        $deactivated = User::factory()->deactivated()->create();
        $this->assertFalse($deactivated->isActive());
        $this->assertFalse($deactivated->canAuthenticate());

        $enrolled = User::factory()->superAdmin()->withTwoFactor()->create();
        $this->assertTrue($enrolled->hasConfirmedTwoFactor());
        $this->assertTrue($enrolled->isSuperAdmin());
        $this->assertCount(8, $enrolled->recoveryCodes());
        $this->assertTrue($enrolled->isActiveSuperAdmin());
    }

    /**
     * Q1 : la règle des deux super administrateurs utilise la même définition
     * du TOTP confirmé que le reste de l'application (secret et date).
     */
    public function test_super_admin_without_two_factor_secret_is_not_counted_as_active(): void
    {
        $user = User::factory()->superAdmin()->withTwoFactor()->create();
        $user->forceFill(['two_factor_secret' => null])->save();

        $this->assertNotNull($user->two_factor_confirmed_at);
        $this->assertFalse($user->hasConfirmedTwoFactor());
        $this->assertFalse($user->isActiveSuperAdmin());
    }

    public function test_an_account_without_password_cannot_be_validated(): void
    {
        $user = User::factory()->notActivated()->create();

        $this->assertNull($user->fresh()->password);
        $this->assertFalse(Auth::validate(['email' => $user->email, 'password' => '']));
        $this->assertFalse(Auth::validate(['email' => $user->email, 'password' => 'nimporte-quoi-de-long']));
    }

    public function test_deactivated_by_references_the_author(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->deactivated()->create();
        $user->forceFill(['deactivated_by' => $admin->id])->save();

        $this->assertTrue($user->fresh()->deactivatedBy->is($admin));
    }
}
