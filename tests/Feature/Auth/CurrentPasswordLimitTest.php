<?php

namespace Tests\Feature\Auth;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\CurrentPasswordVerifier;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Échecs de mot de passe d'un compte connecté (S4 et S5 de SECURITY.md ;
 * décisions S6 et S7, critères 32 à 34 de la spécification 001).
 */
class CurrentPasswordLimitTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private const WRONG = 'valeur-saisie-erronee';

    private User $actor;

    private User $target;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor = $this->accountWithRole(Role::SuperAdmin);
        $this->target = $this->accountWithRole(Role::User);
        $this->actingAs($this->actor);
        // Le rythme des routes (6 par minute) est vérifié à part.
        $this->freezeSecond();
    }

    /**
     * 32, 33 : limite commune aux trois usages, puis blocage du bon mot de passe.
     */
    public function test_ten_failures_across_the_three_forms_lock_every_form(): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->travel(61)->seconds();
            [$response, $bag, $field] = match ($attempt % 3) {
                0 => [$this->confirm(self::WRONG), 'default', 'password'],
                1 => [$this->change(self::WRONG), 'updatePassword', 'current_password'],
                2 => [$this->remove(self::WRONG), 'default', 'password'],
            };
            $response->assertSessionHasErrorsIn($bag, $field);
        }
        $this->assertSame(0, $this->entries(AuditEvent::Lockout)->count());

        // 11e essai, bon mot de passe, autre adresse IP.
        $this->travel(61)->seconds();
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9']);
        $this->confirm(UserFactory::PASSWORD)->assertSessionHasErrors(['password' => "Trop d'essais de mot de passe. Réessayez dans 5 minutes."]);
        $this->assertNull(session('auth.password_confirmed_at'));
        $this->remove(UserFactory::PASSWORD)->assertSessionHasErrors('password');
        $this->change(UserFactory::PASSWORD)->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->assertFalse($this->target->fresh()->isAnonymized());
        $this->assertTrue(Hash::check(UserFactory::PASSWORD, $this->actor->fresh()->password));

        // Changement de rôle : toujours renvoyé vers la confirmation.
        $this->put(route('admin.accounts.role.update', $this->target), ['role' => 'admin'])->assertRedirect(route('password.confirm'));
        $this->assertSame(Role::User, $this->target->fresh()->role);

        // Journal : dix échecs avec leur origine, un seul blocage, aucune valeur.
        $failures = $this->entries(AuditEvent::PasswordCheckFailed)->get();
        $this->assertCount(10, $failures);
        $this->assertEqualsCanonicalizing(
            ['password_confirmation', 'password_change', 'account_removal'],
            $failures->pluck('metadata.source')->unique()->all(),
        );
        $this->assertSame([null], $failures->pluck('actor_id')->unique()->all());
        $this->assertSame([$this->actor->id], $failures->pluck('target_user_id')->unique()->all());
        $lockout = $this->entries(AuditEvent::Lockout)->sole();
        $this->assertSame(['reason' => 'current_password'], $lockout->metadata);
        $this->assertSame(0, AuditLog::query()->where('metadata', 'like', '%'.self::WRONG.'%')->count());

        // Un autre compte n'est pas touché ; le journal est lisible.
        $this->actingAs($this->accountWithRole(Role::Admin))->get(route('admin.audit-log.index'))
            ->assertOk()->assertSee('Mot de passe refusé (compte connecté)')->assertSee("suppression d'un compte");
        $this->confirm(UserFactory::PASSWORD)->assertSessionHasNoErrors();

        // Fin de la fenêtre de 15 minutes.
        $this->travel(15)->minutes();
        $this->actingAs($this->actor);
        $this->confirm(UserFactory::PASSWORD)->assertSessionHasNoErrors();
    }

    /**
     * 32 : un bon mot de passe ne compte pas, et n'efface pas les échecs.
     */
    public function test_a_success_neither_counts_nor_clears_the_failures(): void
    {
        $verifier = app(CurrentPasswordVerifier::class);
        $verify = fn (string $password): bool => $verifier->verify($this->actor, $password, CurrentPasswordVerifier::CONFIRMATION, 'password');

        foreach (range(1, 9) as $attempt) {
            $this->assertFalse($verify(self::WRONG));
        }
        foreach (range(1, 3) as $attempt) {
            $this->assertTrue($verify(UserFactory::PASSWORD));
        }
        $this->assertFalse($verify(self::WRONG));

        $this->confirm(UserFactory::PASSWORD)->assertSessionHasErrors('password');
        $this->postJson(route('password.confirm.store'), ['password' => UserFactory::PASSWORD])->assertUnprocessable();
    }

    /**
     * Un champ vide n'est pas un essai.
     */
    public function test_an_empty_password_is_neither_counted_nor_logged(): void
    {
        $this->confirm('')->assertSessionHasErrors('password');
        $this->change('')->assertSessionHasErrorsIn('updatePassword', 'current_password');
        $this->remove('')->assertSessionHasErrors('password');

        $this->assertSame(0, $this->entries(AuditEvent::PasswordCheckFailed)->count());
    }

    /**
     * 34 : limites propres à chaque action.
     */
    public function test_recovery_codes_and_other_sessions_are_limited(): void
    {
        $this->actingAsConfirmed($this->actor);

        foreach (range(1, 6) as $attempt) {
            $this->post(route('two-factor.regenerate-recovery-codes'))->assertRedirect();
        }
        $this->post(route('two-factor.regenerate-recovery-codes'))->assertTooManyRequests();

        // Compteur séparé.
        foreach (range(1, 6) as $attempt) {
            $this->actingAsConfirmed($this->actor->fresh())->delete(route('account.other-sessions.destroy'))->assertRedirect();
        }
        $this->delete(route('account.other-sessions.destroy'))->assertTooManyRequests();
    }

    /**
     * La route redéclarée garde la confirmation du mot de passe.
     */
    public function test_regenerating_recovery_codes_still_requires_confirmation(): void
    {
        $codes = $this->actor->two_factor_recovery_codes;

        $this->post(route('two-factor.regenerate-recovery-codes'))->assertRedirect(route('password.confirm'));

        $this->assertSame($codes, $this->actor->fresh()->two_factor_recovery_codes);
    }

    private function confirm(string $password): TestResponse
    {
        return $this->from(route('password.confirm'))->post(route('password.confirm.store'), ['password' => $password]);
    }

    private function change(string $password): TestResponse
    {
        return $this->from(route('account.security'))->put(route('user-password.update'), [
            'current_password' => $password, 'password' => 'nouveau-mot-de-passe', 'password_confirmation' => 'nouveau-mot-de-passe',
        ]);
    }

    private function remove(string $password): TestResponse
    {
        return $this->from(route('admin.accounts.remove', $this->target))->post(route('admin.accounts.remove.store', $this->target), [
            'mode' => 'anonymize', 'email' => $this->target->email, 'password' => $password,
        ]);
    }

    private function entries(AuditEvent $event)
    {
        return AuditLog::query()->where('event', $event);
    }
}
