<?php

namespace Tests\Feature\Account;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Sécurité de son propre compte : R7 (fermer ses autres sessions) et R8
 * (changer son mot de passe, régénérer ses codes de secours).
 */
class AccountSecurityTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    public function test_security_page_is_reachable_by_every_role(): void
    {
        foreach (Role::cases() as $role) {
            $this->actingAs($this->accountWithRole($role))
                ->get(route('account.security'))
                ->assertOk()
                ->assertSee(route('user-password.update'), false)
                ->assertSee(route('two-factor.regenerate-recovery-codes'), false)
                ->assertSee(route('account.other-sessions.destroy'), false);
        }
    }

    public function test_security_page_shows_three_cards_with_help_and_confirmed_actions(): void
    {
        $page = $this->actingAs($this->accountWithRole(Role::User))->get(route('account.security'))->assertOk();

        $page->assertSeeInOrder([
            'Changer de mot de passe',
            'Mot de passe actuel',
            'Nouveau mot de passe',
            '12 caractères minimum. Choisissez un mot de passe différent de celui de Microsoft 365.',
            'Confirmation du nouveau mot de passe',
            'Modifier le mot de passe',
            'Codes de secours',
            'Les nouveaux codes invalident les anciens.',
            'Générer de nouveaux codes',
            'Autres sessions',
            'Fermer les autres sessions',
        ]);
        $page->assertSee('aria-describedby="password-aide"', false);
        $this->assertSame(3, substr_count($page->getContent(), 'data-password-reveal'));
        // Confirmations conservées avant les deux actions sans retour.
        $this->assertSame(2, substr_count($page->getContent(), 'data-confirm='));
    }

    public function test_changing_own_password_requires_the_current_one_and_is_journaled(): void
    {
        $user = $this->accountWithRole(Role::User);

        $this->actingAs($user)->from(route('account.security'))->put(route('user-password.update'), [
            'current_password' => 'mauvais-mot-de-passe',
            'password' => 'un-nouveau-mot-de-passe-solide',
            'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
        ])->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->actingAs($user)->from(route('account.security'))->put(route('user-password.update'), [
            'current_password' => UserFactory::PASSWORD,
            'password' => 'un-nouveau-mot-de-passe-solide',
            'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('un-nouveau-mot-de-passe-solide', $user->fresh()->password));
        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::PasswordChanged)->where('target_user_id', $user->id)->count());
    }

    /**
     * Audit F6 : les tentatives sur le mot de passe actuel sont limitées
     * (6 par minute), sans changer la réponse des tentatives autorisées.
     */
    public function test_password_change_attempts_are_limited(): void
    {
        $user = $this->accountWithRole(Role::User);

        for ($i = 1; $i <= 6; $i++) {
            $this->actingAs($user)->from(route('account.security'))->put(route('user-password.update'), [
                'current_password' => 'mauvais-mot-de-passe',
                'password' => 'un-nouveau-mot-de-passe-solide',
                'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
            ])->assertRedirect(route('account.security'))
                ->assertSessionHasErrorsIn('updatePassword', 'current_password');
        }

        $this->actingAs($user)->from(route('account.security'))->put(route('user-password.update'), [
            'current_password' => UserFactory::PASSWORD,
            'password' => 'un-nouveau-mot-de-passe-solide',
            'password_confirmation' => 'un-nouveau-mot-de-passe-solide',
        ])->assertTooManyRequests();

        $this->assertTrue(Hash::check(UserFactory::PASSWORD, $user->fresh()->password));
    }

    public function test_regenerating_recovery_codes_shows_them_once_and_is_journaled(): void
    {
        $user = $this->accountWithRole(Role::User);
        $before = $user->recoveryCodes();

        $this->actingAsConfirmed($user)
            ->from(route('account.security'))
            ->post(route('two-factor.regenerate-recovery-codes'))
            ->assertRedirect(route('account.security'));

        $after = $user->fresh()->recoveryCodes();
        $this->assertNotEquals($before, $after);

        $this->get(route('account.security'))->assertSee($after[0]);
        $this->get(route('account.security'))->assertDontSee($after[0]);

        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::RecoveryCodesRegenerated)->where('target_user_id', $user->id)->count());
    }

    public function test_user_closes_own_other_sessions_and_keeps_the_current_one(): void
    {
        $user = $this->accountWithRole(Role::User);
        $other = $this->accountWithRole(Role::User);

        $this->actingAsConfirmed($user)->get(route('account.security'));
        $current = session()->getId();

        DB::table('sessions')->insert([
            ['id' => $current, 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->unix()],
            ['id' => 'autre-appareil', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->unix()],
            ['id' => 'autre-compte', 'user_id' => $other->id, 'payload' => '', 'last_activity' => now()->unix()],
        ]);

        // Le navigateur présente le cookie de la session en cours.
        $this->withCookie(config('session.cookie'), $current)
            ->delete(route('account.other-sessions.destroy'))
            ->assertRedirect(route('account.security'));

        $this->assertSame([$current], DB::table('sessions')->where('user_id', $user->id)->pluck('id')->all());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $other->id)->count());
        $this->assertAuthenticatedAs($user);

        $entry = AuditLog::query()->where('event', AuditEvent::SessionsClosed)->sole();
        $this->assertSame($user->id, $entry->actor_id);
        $this->assertSame($user->id, $entry->target_user_id);
        $this->assertSame(['scope' => 'others'], $entry->metadata);
    }
}
