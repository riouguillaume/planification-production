<?php

namespace Tests\Feature\Admin;

use App\Actions\Accounts\EnsureSuperAdminQuorum;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Exceptions\AccountActionRefused;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Règle des deux super administrateurs actifs (C7, critère 20, Q1), y
 * compris pour la réinitialisation du TOTP (M3), et changement de rôle (C6,
 * critère 19).
 *
 * Limite : la concurrence (deux requêtes simultanées) n'est pas
 * reproductible en PHPUnit mono-processus ; le verrou (lockForUpdate) est
 * vérifié par revue de code dans EnsureSuperAdminQuorum.
 */
class SuperAdminQuorumTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private const QUORUM_MESSAGE = 'Action refusée : au moins deux super administrateurs actifs (compte activé et double authentification configurée) sont requis.';

    private const TWO_FACTOR_RESET_QUORUM_MESSAGE = 'Réinitialisation refusée : sans double authentification, ce super administrateur ne compterait plus '
        .'parmi les actifs, et au moins deux super administrateurs actifs (compte activé et double authentification configurée) sont requis.';

    public function test_deactivating_a_super_admin_is_refused_when_two_would_not_remain(): void
    {
        $actor = $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::SuperAdmin);

        $this->actingAsConfirmed($actor)
            ->from(route('admin.accounts.show', $target))
            ->post(route('admin.accounts.deactivate', $target))
            ->assertRedirect(route('admin.accounts.show', $target))
            ->assertSessionHasErrors(['account' => self::QUORUM_MESSAGE]);

        $this->assertTrue($target->fresh()->isActive());
        $this->assertSame(0, AuditLog::query()->where('event', AuditEvent::UserDeactivated)->count());
    }

    public function test_demoting_a_super_admin_is_refused_when_two_would_not_remain(): void
    {
        $actor = $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::SuperAdmin);

        $this->actingAsConfirmed($actor)
            ->from(route('admin.accounts.show', $target))
            ->put(route('admin.accounts.role.update', $target), ['role' => Role::Admin->value])
            ->assertSessionHasErrors(['account' => self::QUORUM_MESSAGE]);

        $this->assertSame(Role::SuperAdmin, $target->fresh()->role);
    }

    public function test_deactivation_and_demotion_are_accepted_when_two_remain(): void
    {
        $actor = $this->accountWithRole(Role::SuperAdmin);
        $this->accountWithRole(Role::SuperAdmin);
        $first = $this->accountWithRole(Role::SuperAdmin);
        $second = $this->accountWithRole(Role::SuperAdmin);

        $this->actingAsConfirmed($actor)->post(route('admin.accounts.deactivate', $first))->assertSessionHasNoErrors();
        $this->assertFalse($first->fresh()->isActive());

        $this->actingAsConfirmed($actor)
            ->put(route('admin.accounts.role.update', $second), ['role' => Role::Admin->value])
            ->assertSessionHasNoErrors();
        $this->assertSame(Role::Admin, $second->fresh()->role);

        // Il en reste exactement deux : une nouvelle rétrogradation est refusée.
        $last = User::query()->where('role', Role::SuperAdmin)->whereKeyNot($actor->id)->whereNull('deactivated_at')->sole();
        $this->actingAsConfirmed($actor)
            ->put(route('admin.accounts.role.update', $last), ['role' => Role::User->value])
            ->assertSessionHasErrors(['account' => self::QUORUM_MESSAGE]);
    }

    public function test_super_admins_not_activated_or_without_totp_do_not_count(): void
    {
        $actor = $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::SuperAdmin);
        User::factory()->superAdmin()->notActivated()->create();
        User::factory()->superAdmin()->create(); // activé, TOTP non confirmé
        User::factory()->superAdmin()->withTwoFactor()->deactivated()->create();

        $this->actingAsConfirmed($actor)
            ->from(route('admin.accounts.show', $target))
            ->post(route('admin.accounts.deactivate', $target))
            ->assertSessionHasErrors(['account' => self::QUORUM_MESSAGE]);
    }

    public function test_removing_a_super_admin_who_does_not_count_is_accepted(): void
    {
        $actor = $this->accountWithRole(Role::SuperAdmin);
        $this->accountWithRole(Role::SuperAdmin);
        $pending = User::factory()->superAdmin()->notActivated()->create();

        $this->actingAsConfirmed($actor)->post(route('admin.accounts.deactivate', $pending))->assertSessionHasNoErrors();
        $this->assertFalse($pending->fresh()->isActive());
    }

    public function test_quorum_rule_must_run_inside_a_transaction_and_refuses_explicitly(): void
    {
        $only = $this->accountWithRole(Role::SuperAdmin);
        $this->accountWithRole(Role::SuperAdmin);

        $this->expectException(AccountActionRefused::class);
        $this->expectExceptionMessage(self::QUORUM_MESSAGE);

        // RefreshDatabase ouvre déjà une transaction.
        app(EnsureSuperAdminQuorum::class)($only);
    }

    /**
     * M3 : réinitialiser le TOTP d'un super administrateur le retire des
     * actifs (Q1) ; refusé s'il en resterait moins de deux.
     */
    public function test_two_factor_reset_of_a_super_admin_is_refused_when_two_would_not_remain(): void
    {
        Notification::fake();

        $actor = $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::SuperAdmin);
        $password = $target->password;

        $this->actingAsConfirmed($actor)
            ->from(route('admin.accounts.show', $target))
            ->post(route('admin.accounts.two-factor.reset', $target))
            ->assertRedirect(route('admin.accounts.show', $target))
            ->assertSessionHasErrors(['account' => self::TWO_FACTOR_RESET_QUORUM_MESSAGE]);

        $target->refresh();
        $this->assertTrue($target->hasConfirmedTwoFactor());
        $this->assertSame($password, $target->password);
        $this->assertSame(0, AuditLog::query()->where('event', AuditEvent::TwoFactorReset)->count());
        Notification::assertNothingSent();
    }

    public function test_two_factor_reset_of_a_super_admin_is_accepted_when_two_remain(): void
    {
        Notification::fake();

        $actor = $this->accountWithRole(Role::SuperAdmin);
        $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::SuperAdmin);

        $this->actingAsConfirmed($actor)
            ->post(route('admin.accounts.two-factor.reset', $target))
            ->assertRedirect(route('admin.accounts.show', $target))
            ->assertSessionHasNoErrors();

        $this->assertFalse($target->fresh()->hasConfirmedTwoFactor());
        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::TwoFactorReset)->where('target_user_id', $target->id)->count());
    }

    /**
     * M3, exception : la commande serveur de dernier recours (P5 bis) n'est
     * pas soumise à la règle des deux.
     */
    public function test_server_command_is_not_bound_by_the_quorum_rule(): void
    {
        Notification::fake();

        $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::SuperAdmin);

        $this->artisan('app:reset-two-factor', ['email' => $target->email, '--force' => true])->assertSuccessful();

        $this->assertFalse($target->fresh()->hasConfirmedTwoFactor());
    }

    public function test_super_admin_changes_a_role_and_it_is_journaled(): void
    {
        $actor = $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($actor)
            ->put(route('admin.accounts.role.update', $target), ['role' => Role::Admin->value])
            ->assertRedirect(route('admin.accounts.show', $target))
            ->assertSessionHasNoErrors();

        $this->assertSame(Role::Admin, $target->fresh()->role);

        $entry = AuditLog::query()->where('event', AuditEvent::UserRoleChanged)->sole();
        $this->assertSame($actor->id, $entry->actor_id);
        $this->assertSame($target->id, $entry->target_user_id);
        // MySQL réordonne les clés d'un document JSON : comparaison sans ordre.
        $this->assertEquals(['from' => 'user', 'to' => 'admin'], $entry->metadata);
    }

    public function test_admin_cannot_submit_a_role_change(): void
    {
        $admin = $this->accountWithRole(Role::Admin);
        $target = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($admin)
            ->put(route('admin.accounts.role.update', $target), ['role' => Role::Admin->value])
            ->assertForbidden();

        $this->assertSame(Role::User, $target->fresh()->role);
    }

    public function test_changing_to_the_same_role_is_refused_with_a_message(): void
    {
        $actor = $this->accountWithRole(Role::SuperAdmin);
        $target = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($actor)
            ->from(route('admin.accounts.show', $target))
            ->put(route('admin.accounts.role.update', $target), ['role' => Role::User->value])
            ->assertSessionHasErrors(['account' => 'Le compte a déjà ce rôle.']);
    }
}
