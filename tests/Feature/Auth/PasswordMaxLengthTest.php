<?php

namespace Tests\Feature\Auth;

use App\Actions\Accounts\SendActivationLink;
use App\Actions\Fortify\UpdateUserPassword;
use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Longueur maximale d'un mot de passe : 72 octets (limite de bcrypt, audit
 * F3), partout où un mot de passe est choisi.
 */
class PasswordMaxLengthTest extends TestCase
{
    use RefreshDatabase;

    private const MESSAGE = 'Le champ mot de passe ne doit pas dépasser 72 octets (environ 72 caractères sans accent).';

    public function test_limit_is_72_bytes(): void
    {
        $this->assertSame(72, UpdateUserPassword::PASSWORD_MAX_BYTES);
    }

    public function test_password_change_accepts_72_bytes_and_refuses_73(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->changePassword($user, str_repeat('a', 73))
            ->assertSessionHasErrorsIn('updatePassword', ['password' => self::MESSAGE]);
        $this->assertTrue(Hash::check(UserFactory::PASSWORD, $user->fresh()->password));

        $this->changePassword($user, str_repeat('a', 72))->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check(str_repeat('a', 72), $user->fresh()->password));
    }

    public function test_limit_counts_bytes_not_characters(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        // 37 caractères accentués = 74 octets en UTF-8 : refusé.
        $this->changePassword($user, str_repeat('é', 37))
            ->assertSessionHasErrorsIn('updatePassword', ['password' => self::MESSAGE]);

        // 36 caractères accentués = 72 octets : accepté.
        $this->changePassword($user, str_repeat('é', 36))->assertSessionHasNoErrors();
    }

    public function test_activation_refuses_a_password_over_72_bytes(): void
    {
        $user = User::factory()->notActivated()->create();
        $token = Password::broker(SendActivationLink::BROKER)->createToken($user);
        $password = str_repeat('a', 73);

        $this->from(route('account.activation', ['token' => $token]))
            ->post(route('account.activation.store'), [
                'token' => $token,
                'email' => $user->email,
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertSessionHasErrors(['password' => self::MESSAGE]);

        $this->assertFalse($user->fresh()->isActivated());
    }

    public function test_reset_refuses_a_password_over_72_bytes(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $token = Password::broker('users')->createToken($user);
        $password = str_repeat('a', 73);

        $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => $password,
                'password_confirmation' => $password,
            ])
            ->assertSessionHasErrors(['password' => self::MESSAGE]);

        $this->assertTrue(Hash::check(UserFactory::PASSWORD, $user->fresh()->password));
    }

    public function test_installation_page_refuses_a_password_over_72_bytes(): void
    {
        config(['installation.token' => 'jeton-d-installation-de-test-0123456789abcdef']);
        $password = str_repeat('a', 73);

        $this->post(route('installation.store'), [
            'token' => 'jeton-d-installation-de-test-0123456789abcdef',
            'last_name' => 'Premier',
            'first_name' => 'Admin',
            'email' => 'premier.admin@example.com',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasErrors(['password' => self::MESSAGE]);

        $this->assertSame(0, User::query()->count());
    }

    public function test_command_refuses_a_password_over_72_bytes(): void
    {
        $password = str_repeat('a', 73);

        $this->artisan('app:create-super-admin')
            ->expectsQuestion('Nom', 'Durand')
            ->expectsQuestion('Prénom', 'Marie')
            ->expectsQuestion('Adresse e-mail Microsoft 365', 'marie.durand@example.com')
            ->expectsQuestion('Mot de passe (12 caractères minimum, différent de celui de Microsoft 365)', $password)
            ->expectsQuestion('Confirmation du mot de passe', $password)
            ->expectsOutputToContain('ne doit pas dépasser 72 octets')
            ->assertFailed();

        $this->assertSame(0, User::query()->count());
    }

    private function changePassword(User $user, string $password): TestResponse
    {
        return $this->actingAs($user)->from(route('account.security'))->put(route('user-password.update'), [
            'current_password' => UserFactory::PASSWORD,
            'password' => $password,
            'password_confirmation' => $password,
        ]);
    }
}
