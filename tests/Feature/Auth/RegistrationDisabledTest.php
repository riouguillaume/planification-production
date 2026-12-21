<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Critère 1 : aucune inscription libre.
 */
class RegistrationDisabledTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seconde moitié du critère 1 : la seule route de création de compte
     * exige une session authentifiée (un invité est renvoyé à la connexion,
     * aussi en JSON). Le refus aux rôles non administrateurs est vérifié par
     * AccountAuthorizationTest::test_creation_matrix.
     */
    public function test_guest_cannot_create_an_account(): void
    {
        $payload = [
            'last_name' => 'Intrus',
            'first_name' => 'Ivan',
            'email' => 'intrus@example.com',
            'role' => Role::SuperAdmin->value,
        ];

        $this->post(route('admin.accounts.store'), $payload)->assertRedirect(route('login'));
        $this->postJson(route('admin.accounts.store'), $payload)->assertUnauthorized();

        $this->assertSame(0, User::query()->count());
    }

    public function test_only_the_administration_route_creates_accounts(): void
    {
        $creationRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('POST', $route->methods(), true))
            ->map(fn ($route) => $route->uri())
            ->filter(fn (string $uri) => preg_match('#register|signup|user$|users$|accounts$#', $uri) === 1)
            ->values()
            ->all();

        $this->assertSame(['admin/accounts'], $creationRoutes);
    }

    public function test_registration_page_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_registration_request_is_not_accepted(): void
    {
        $this->post('/register', [
            'email' => 'intrus@example.com',
            'password' => 'un-mot-de-passe-long',
            'password_confirmation' => 'un-mot-de-passe-long',
        ])->assertNotFound();
    }

    public function test_no_registration_route_is_declared(): void
    {
        $this->assertFalse(Route::has('register'));
        $this->assertFalse(Route::has('register.store'));
    }

    public function test_unwanted_fortify_features_are_not_exposed(): void
    {
        $this->assertFalse(Route::has('user-profile-information.update'));
        $this->assertFalse(Route::has('verification.notice'));
        $this->assertFalse(Route::has('passkey.login'));
        $this->assertFalse(Route::has('passkey.store'));
    }

    public function test_expected_fortify_features_are_exposed(): void
    {
        $this->assertTrue(Route::has('login.store'));
        $this->assertTrue(Route::has('logout'));
        $this->assertTrue(Route::has('password.email'));
        $this->assertTrue(Route::has('two-factor.login.store'));
        $this->assertTrue(Route::has('two-factor.enable'));
        $this->assertTrue(Route::has('two-factor.confirm'));
        $this->assertTrue(Route::has('two-factor.regenerate-recovery-codes'));
        // R8 : l'utilisateur connecté peut changer son mot de passe.
        $this->assertTrue(Route::has('user-password.update'));
    }
}
