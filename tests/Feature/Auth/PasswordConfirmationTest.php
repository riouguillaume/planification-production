<?php

namespace Tests\Feature\Auth;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Confirmation du mot de passe pour les actions sensibles : critères 12
 * et 18 (C5, 15 minutes).
 */
class PasswordConfirmationTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    public function test_management_pages_ask_for_the_password_without_recent_confirmation(): void
    {
        $admin = $this->accountWithRole(Role::Admin);
        $target = $this->accountWithRole(Role::User);

        $this->actingAs($admin)->get(route('admin.accounts.index'))->assertRedirect(route('password.confirm'));
        $this->actingAs($admin)->get(route('admin.audit-log.index'))->assertRedirect(route('password.confirm'));
        $this->actingAs($admin)->post(route('admin.accounts.deactivate', $target))->assertRedirect(route('password.confirm'));
        $this->assertTrue($target->fresh()->isActive());
    }

    public function test_confirmation_is_not_asked_again_before_15_minutes(): void
    {
        $admin = $this->accountWithRole(Role::Admin);

        $this->actingAsConfirmed($admin);
        $this->travel(14)->minutes();

        $this->get(route('admin.accounts.index'))->assertOk();
    }

    public function test_confirmation_is_asked_again_after_15_minutes(): void
    {
        $admin = $this->accountWithRole(Role::Admin);
        $target = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($admin);
        $this->travel(15)->minutes();
        $this->travel(1)->seconds();

        $this->get(route('admin.accounts.index'))->assertRedirect(route('password.confirm'));
        $this->post(route('admin.accounts.deactivate', $target))->assertRedirect(route('password.confirm'));
        $this->assertTrue($target->fresh()->isActive());
    }

    public function test_confirming_the_password_gives_access_again(): void
    {
        $admin = $this->accountWithRole(Role::Admin);

        $this->actingAs($admin)->get(route('admin.accounts.index'))->assertRedirect(route('password.confirm'));

        $this->post(route('password.confirm.store'), ['password' => UserFactory::PASSWORD])
            ->assertRedirect(route('admin.accounts.index'));

        $this->get(route('admin.accounts.index'))->assertOk();
    }

    public function test_closing_own_other_sessions_and_regenerating_recovery_codes_require_confirmation(): void
    {
        $user = $this->accountWithRole(Role::User);

        $this->actingAs($user)->delete(route('account.other-sessions.destroy'))->assertRedirect(route('password.confirm'));
        $this->actingAs($user)->post(route('two-factor.regenerate-recovery-codes'))->assertRedirect(route('password.confirm'));
    }
}
