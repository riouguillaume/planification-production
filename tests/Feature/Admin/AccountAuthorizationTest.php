<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Matrice rôle × action de la gestion des comptes (P12, ADR 0007) :
 * critères 1, 10 et 19, règles R3, R4, R7, R10, C6 et Q8.
 */
class AccountAuthorizationTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private const ACTIONS = [
        'show', 'edit', 'update', 'deactivate', 'reactivate', 'changeRole',
        'resetTwoFactor', 'resendActivation', 'closeSessions',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        // Deux super administrateurs actifs en plus de l'acteur : la règle
        // C7 ne doit pas interférer avec la matrice des droits.
        $this->accountWithRole(Role::SuperAdmin);
        $this->accountWithRole(Role::SuperAdmin);
    }

    /**
     * @return array<string, array{Role, Role, string, bool}>
     */
    public static function matrix(): array
    {
        $cases = [];

        foreach (Role::cases() as $actor) {
            foreach (Role::cases() as $target) {
                foreach (self::ACTIONS as $action) {
                    $allowed = match ($actor) {
                        Role::SuperAdmin => true,
                        Role::Admin => in_array($action, ['show'], true)
                            || ($target === Role::User && $action !== 'changeRole'),
                        Role::User => false,
                    };

                    $cases["{$actor->value} -> {$target->value} : {$action}"] = [$actor, $target, $action, $allowed];
                }
            }
        }

        return $cases;
    }

    #[DataProvider('matrix')]
    public function test_role_by_action_matrix(Role $actorRole, Role $targetRole, string $action, bool $allowed): void
    {
        $actor = $this->accountWithRole($actorRole);
        $target = $this->targetFor($targetRole, $action);

        $response = $this->perform($this->actingAsConfirmed($actor), $action, $target);

        if ($allowed) {
            $this->assertNotSame(403, $response->getStatusCode(), "Action {$action} refusée à tort.");
            $this->assertTrue(in_array($response->getStatusCode(), [200, 302], true));
            $response->assertSessionHasNoErrors();
        } else {
            $response->assertForbidden();
        }
    }

    /**
     * @return array<string, array{Role, Role, bool}>
     */
    public static function creationMatrix(): array
    {
        $cases = [];

        foreach (Role::cases() as $actor) {
            foreach (Role::cases() as $created) {
                $allowed = $actor === Role::SuperAdmin || ($actor === Role::Admin && $created === Role::User);
                $cases["{$actor->value} crée {$created->value}"] = [$actor, $created, $allowed];
            }
        }

        return $cases;
    }

    #[DataProvider('creationMatrix')]
    public function test_creation_matrix(Role $actorRole, Role $createdRole, bool $allowed): void
    {
        $actor = $this->accountWithRole($actorRole);

        $response = $this->actingAsConfirmed($actor)->post(route('admin.accounts.store'), [
            'last_name' => 'Martin',
            'first_name' => 'Claire',
            'email' => 'claire.martin@example.com',
            'role' => $createdRole->value,
        ]);

        if ($allowed) {
            $response->assertRedirect();
            $this->assertDatabaseHas('users', ['email' => 'claire.martin@example.com', 'role' => $createdRole->value]);
        } else {
            $response->assertForbidden();
            $this->assertDatabaseMissing('users', ['email' => 'claire.martin@example.com']);
        }
    }

    public function test_user_reaches_no_management_page(): void
    {
        $user = $this->accountWithRole(Role::User);

        // Refus immédiat, sans même demander la confirmation du mot de passe.
        $this->actingAs($user)->get(route('admin.accounts.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.accounts.create'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.audit-log.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.accounts.show', $user))->assertForbidden();
    }

    public function test_administrators_reach_the_list_the_creation_page_and_the_journal(): void
    {
        foreach ([Role::SuperAdmin, Role::Admin] as $role) {
            $actor = $this->accountWithRole($role);

            $this->actingAsConfirmed($actor)->get(route('admin.accounts.index'))->assertOk();
            $this->actingAsConfirmed($actor)->get(route('admin.accounts.create'))->assertOk();
            $this->actingAsConfirmed($actor)->get(route('admin.audit-log.index'))->assertOk();
        }
    }

    public function test_admin_creation_form_only_offers_the_user_role(): void
    {
        $admin = $this->accountWithRole(Role::Admin);

        $this->actingAsConfirmed($admin)->get(route('admin.accounts.create'))
            ->assertSee('value="user"', false)
            ->assertDontSee('value="admin"', false)
            ->assertDontSee('value="super_admin"', false);
    }

    public function test_nobody_deactivates_or_changes_the_role_of_their_own_account(): void
    {
        $superAdmin = $this->accountWithRole(Role::SuperAdmin);

        $this->actingAsConfirmed($superAdmin)->post(route('admin.accounts.deactivate', $superAdmin))->assertForbidden();
        $this->actingAsConfirmed($superAdmin)
            ->put(route('admin.accounts.role.update', $superAdmin), ['role' => Role::Admin->value])
            ->assertForbidden();

        $admin = $this->accountWithRole(Role::Admin);
        $this->actingAsConfirmed($admin)->post(route('admin.accounts.deactivate', $admin))->assertForbidden();

        $this->assertTrue($superAdmin->fresh()->isActive());
        $this->assertSame(Role::SuperAdmin, $superAdmin->fresh()->role);
        $this->assertTrue($admin->fresh()->isActive());
    }

    public function test_role_form_is_shown_to_super_admin_only(): void
    {
        $target = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($this->accountWithRole(Role::SuperAdmin))
            ->get(route('admin.accounts.show', $target))
            ->assertSee(route('admin.accounts.role.update', $target), false);

        $this->actingAsConfirmed($this->accountWithRole(Role::Admin))
            ->get(route('admin.accounts.show', $target))
            ->assertOk()
            ->assertDontSee(route('admin.accounts.role.update', $target), false);
    }

    /**
     * Page d'un compte : les actions proposées suivent les droits et l'état.
     */
    public function test_account_page_offers_only_the_allowed_actions(): void
    {
        $superAdmin = $this->accountWithRole(Role::SuperAdmin);
        $admin = $this->accountWithRole(Role::Admin);
        $user = $this->accountWithRole(Role::User);
        $pending = User::factory()->notActivated()->create(['role' => Role::User]);
        $deactivated = User::factory()->create(['role' => Role::User, 'deactivated_at' => now()]);

        $all = ['edit', 'role.update', 'activation-link.store', 'sessions.destroy', 'two-factor.reset', 'deactivate', 'remove'];
        $cases = [
            [$superAdmin, $user, ['edit', 'role.update', 'sessions.destroy', 'two-factor.reset', 'deactivate', 'remove']],
            [$superAdmin, $superAdmin, ['edit', 'sessions.destroy', 'two-factor.reset']],
            [$superAdmin, $pending, ['edit', 'role.update', 'activation-link.store', 'deactivate', 'remove']],
            [$admin, $user, ['edit', 'sessions.destroy', 'two-factor.reset', 'deactivate']],
            [$admin, $superAdmin, []],
        ];

        foreach ($cases as [$actor, $target, $expected]) {
            $page = $this->actingAs($actor)->get(route('admin.accounts.show', $target))->assertOk();

            foreach ($all as $name) {
                $url = '"'.route("admin.accounts.{$name}", $target).'"';
                in_array($name, $expected, true) ? $page->assertSee($url, false) : $page->assertDontSee($url, false);
            }

            // CSP (ADR 0008) : aucun style en ligne.
            $this->assertStringNotContainsString('style=', $page->getContent());
        }

        $this->actingAs($admin)->get(route('admin.accounts.show', $superAdmin))->assertSee('pas le modifier');
        $this->actingAs($superAdmin)->get(route('admin.accounts.show', $deactivated))
            ->assertSee('Réactiver')
            ->assertSee('Désactivé le')
            ->assertDontSee('data-confirm-title', false);
    }

    private function targetFor(Role $role, string $action): User
    {
        $factory = User::factory()->state(['role' => $role]);

        return match ($action) {
            'resendActivation' => $factory->notActivated()->create(),
            'reactivate' => $factory->withTwoFactor()->deactivated()->create(),
            default => $factory->withTwoFactor()->create(),
        };
    }

    private function perform(self $test, string $action, User $target): TestResponse
    {
        return match ($action) {
            'show' => $test->get(route('admin.accounts.show', $target)),
            'edit' => $test->get(route('admin.accounts.edit', $target)),
            'update' => $test->put(route('admin.accounts.update', $target), [
                'last_name' => 'Nouveau',
                'first_name' => $target->first_name,
                'email' => $target->email,
            ]),
            'deactivate' => $test->post(route('admin.accounts.deactivate', $target)),
            'reactivate' => $test->delete(route('admin.accounts.reactivate', $target)),
            'changeRole' => $test->put(route('admin.accounts.role.update', $target), [
                'role' => $target->role === Role::User ? Role::Admin->value : Role::User->value,
            ]),
            'resetTwoFactor' => $test->post(route('admin.accounts.two-factor.reset', $target)),
            'resendActivation' => $test->post(route('admin.accounts.activation-link.store', $target)),
            'closeSessions' => $test->delete(route('admin.accounts.sessions.destroy', $target)),
        };
    }
}
