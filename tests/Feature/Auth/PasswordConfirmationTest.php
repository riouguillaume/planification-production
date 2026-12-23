<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use App\Http\Requests\Admin\RemoveAccountRequest;
use App\Models\User;
use App\Rules\CurrentPassword;
use App\Services\CurrentPasswordVerifier;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\InteractsWithTwoFactor;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Confirmation du mot de passe pour les actions sensibles : critères 12
 * et 18 (C5, révisée le 2026-12-22 : une fois par session, jamais pour une
 * consultation de l'administration).
 */
class PasswordConfirmationTest extends TestCase
{
    use InteractsWithTwoFactor, ManagesAccounts, RefreshDatabase;

    public function test_administration_is_consulted_without_password(): void
    {
        $admin = $this->accountWithRole(Role::Admin);
        $target = $this->accountWithRole(Role::User);

        $this->actingAs($admin);

        $this->get(route('admin.accounts.index'))->assertOk();
        $this->get(route('admin.accounts.create'))->assertOk();
        $this->get(route('admin.accounts.show', $target))->assertOk();
        $this->get(route('admin.accounts.edit', $target))->assertOk();
        $this->get(route('admin.audit-log.index'))->assertOk();
    }

    /**
     * Garde-fou pour les routes futures : aucune lecture ne demande le mot
     * de passe, toute écriture le demande. Seule exception : la suppression
     * d'un compte (ADR 0015), dont le formulaire exige le mot de passe à
     * chaque envoi (AccountRemovalTest), avec des essais limités.
     */
    public function test_every_administration_write_and_no_read_requires_confirmation(): void
    {
        $reads = $writes = 0;

        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with((string) $route->getName(), 'admin.')) {
                continue;
            }

            $isRead = in_array('GET', $route->methods(), true);
            $isRead ? $reads++ : $writes++;

            if ($route->getName() === 'admin.accounts.remove.store') {
                $this->assertContains('throttle:6,1', $route->gatherMiddleware());
                $this->assertContainsEquals(new CurrentPassword(CurrentPasswordVerifier::ACCOUNT_REMOVAL), $this->removalRules()['password']);

                continue;
            }

            $this->assertSame(! $isRead, in_array('password.confirm', $route->gatherMiddleware(), true), $route->getName());
        }

        $this->assertGreaterThan(0, $reads);
        $this->assertGreaterThan(0, $writes);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function removalRules(): array
    {
        $request = RemoveAccountRequest::create('/');
        $request->setRouteResolver(fn () => new class
        {
            public function parameter(): User
            {
                return new User;
            }
        });

        return $request->rules();
    }

    public function test_real_login_does_not_count_as_confirmation_and_password_is_asked_once(): void
    {
        $admin = $this->accountWithRole(Role::Admin);
        $first = $this->accountWithRole(Role::User);
        $second = $this->accountWithRole(Role::User);

        $this->submitPassword($admin);
        $this->submitTwoFactor(['code' => $this->currentOtp($admin)]);
        $this->assertAuthenticatedAs($admin);

        // Première modification : interrompue, non exécutée.
        $page = route('admin.accounts.show', $first);
        $this->get($page)->assertOk();
        $this->from($page)->post(route('admin.accounts.deactivate', $first))->assertRedirect(route('password.confirm'));
        $this->assertTrue($first->fresh()->isActive());

        $this->post(route('password.confirm.store'), ['password' => 'mauvais-mot-de-passe']);
        $this->post(route('admin.accounts.deactivate', $first))->assertRedirect(route('password.confirm'));
        $this->assertTrue($first->fresh()->isActive());

        $this->from($page)->post(route('admin.accounts.deactivate', $first));
        $this->post(route('password.confirm.store'), ['password' => UserFactory::PASSWORD])
            ->assertRedirect($page)
            ->assertSessionHas('status');

        // Validée de nouveau, elle passe ; les suivantes aussi.
        $this->post(route('admin.accounts.deactivate', $first))->assertRedirect($page);
        $this->assertFalse($first->fresh()->isActive());
        $this->post(route('admin.accounts.deactivate', $second))->assertRedirect(route('admin.accounts.show', $second));
        $this->assertFalse($second->fresh()->isActive());
    }

    /**
     * Session active plus longtemps que le délai d'inactivité (2 heures) :
     * la confirmation reste valable.
     */
    public function test_confirmation_lasts_as_long_as_the_active_session(): void
    {
        $admin = $this->accountWithRole(Role::Admin);
        $target = $this->accountWithRole(Role::User);
        $this->actingAsConfirmed($admin);

        for ($i = 0; $i < 10; $i++) {
            $this->get(route('admin.accounts.index'))->assertOk();
            $this->travel(100)->minutes();
        }

        $this->post(route('admin.accounts.deactivate', $target))->assertRedirect(route('admin.accounts.show', $target));
        $this->assertFalse($target->fresh()->isActive());
    }

    public function test_confirmation_ends_with_the_session(): void
    {
        $admin = $this->accountWithRole(Role::Admin);
        $target = $this->accountWithRole(Role::User);

        // Expiration par inactivité.
        $this->actingAsConfirmed($admin)->get(route('admin.accounts.index'))->assertOk();
        $this->travel(121)->minutes();
        $this->get(route('admin.accounts.index'));
        $this->assertFalse(session()->has('auth.password_confirmed_at'));

        // Déconnexion.
        $this->actingAsConfirmed($admin)->post(route('logout'));
        $this->assertFalse(session()->has('auth.password_confirmed_at'));
        $this->actingAs($admin)->post(route('admin.accounts.deactivate', $target))->assertRedirect(route('password.confirm'));
        $this->assertTrue($target->fresh()->isActive());
    }

    public function test_interrupted_account_creation_keeps_the_input(): void
    {
        Notification::fake();
        $data = ['last_name' => 'Durand', 'first_name' => 'Zoé', 'email' => 'zoe.durand@example.test', 'role' => Role::User->value];

        $this->actingAs($this->accountWithRole(Role::Admin));
        $this->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), $data + ['password' => 'ne-pas-garder'])
            ->assertRedirect(route('password.confirm'));
        $this->assertStringNotContainsString('ne-pas-garder', (string) json_encode(session()->all()));
        $this->assertDatabaseMissing('users', ['email' => $data['email']]);

        $this->post(route('password.confirm.store'), ['password' => UserFactory::PASSWORD])
            ->assertRedirect(route('admin.accounts.create'));
        $this->get(route('admin.accounts.create'))
            ->assertSee('Mot de passe confirmé.')
            ->assertSee('value="Durand"', false)
            ->assertSee('value="zoe.durand@example.test"', false);

        $this->post(route('admin.accounts.store'), $data)->assertSessionHasNoErrors();
        $this->assertTrue(User::query()->where('email', $data['email'])->exists());
    }

    public function test_closing_own_other_sessions_and_regenerating_recovery_codes_require_confirmation(): void
    {
        $user = $this->accountWithRole(Role::User);

        $this->actingAs($user)->delete(route('account.other-sessions.destroy'))->assertRedirect(route('password.confirm'));
        $this->actingAs($user)->post(route('two-factor.regenerate-recovery-codes'))->assertRedirect(route('password.confirm'));
    }
}
