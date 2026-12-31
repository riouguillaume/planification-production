<?php

namespace Tests\Feature\Admin;

use App\Actions\Accounts\ActivateAccount;
use App\Actions\Accounts\RemoveAccount;
use App\Actions\Accounts\SendActivationLink;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\AccountRemovalMode;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Exceptions\AccountActionRefused;
use App\Models\AuditLog;
use App\Models\HrEntry;
use App\Models\Operation;
use App\Models\Person;
use App\Models\User;
use App\Support\HalfDay;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Suppression et anonymisation immédiate d'un compte (P9 révisée, ADR 0015) :
 * critères 26 à 31 de la spécification 001, RH-13 de la spécification 002.
 */
class AccountRemovalTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /** Mot de passe des comptes de UserFactory. */
    private const PASSWORD = 'password';

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        $this->superAdmin = $this->accountWithRole(Role::SuperAdmin);
        $this->superAdmin->forceFill(['password' => self::PASSWORD])->save();
        $this->accountWithRole(Role::SuperAdmin);
        $this->actingAs($this->superAdmin);
    }

    /**
     * 26 : ni administrateur, ni utilisateur ; jamais son propre compte.
     */
    public function test_only_a_super_admin_removes_an_account_and_never_their_own(): void
    {
        $target = $this->accountWithRole(Role::User);

        foreach ([Role::Admin, Role::User] as $role) {
            $actor = $this->accountWithRole($role);
            $actor->forceFill(['password' => self::PASSWORD])->save();
            $this->actingAs($actor);
            $this->get(route('admin.accounts.remove', $target))->assertForbidden();
            $this->remove($target, AccountRemovalMode::Anonymize)->assertForbidden();
        }
        $this->actingAs($this->accountWithRole(Role::Admin))->get(route('admin.accounts.show', $target))
            ->assertOk()->assertDontSee(route('admin.accounts.remove', $target));

        $this->actingAs($this->superAdmin);
        $this->get(route('admin.accounts.show', $this->superAdmin))->assertDontSee(route('admin.accounts.remove', $this->superAdmin));
        $this->get(route('admin.accounts.remove', $this->superAdmin))->assertForbidden();
        $this->remove($this->superAdmin, AccountRemovalMode::Anonymize)->assertForbidden();

        $this->get(route('admin.accounts.show', $target))->assertSee(route('admin.accounts.remove', $target));
        $this->assertFalse($target->fresh()->isAnonymized());
        $this->assertFalse($this->superAdmin->fresh()->isAnonymized());
    }

    /**
     * 27 : adresse du compte et mot de passe exigés, même si le mot de passe
     * a déjà été confirmé dans la session.
     */
    public function test_the_email_and_the_password_are_required(): void
    {
        $target = $this->accountWithRole(Role::User);
        $this->actingAsConfirmed($this->superAdmin);

        $this->remove($target, AccountRemovalMode::Anonymize, ['email' => 'autre@example.test'])->assertSessionHasErrors('email');
        $this->remove($target, AccountRemovalMode::Anonymize, ['email' => ['x']])->assertSessionHasErrors('email');
        $this->get(route('admin.accounts.remove', $target))->assertOk();
        $this->remove($target, AccountRemovalMode::Anonymize, ['password' => 'faux'])->assertSessionHasErrors('password');
        $this->remove($target, AccountRemovalMode::Anonymize, ['password' => ['x']])->assertSessionHasErrors('password');
        $this->remove($target, AccountRemovalMode::Anonymize, ['mode' => 'autre'])->assertSessionHasErrors('mode');

        $this->assertFalse($target->fresh()->isAnonymized());
        $this->remove($target, AccountRemovalMode::Anonymize, ['email' => ' '.strtoupper($target->email)])->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->isAnonymized());

        // Septième essai dans la minute.
        $this->remove($this->accountWithRole(Role::User), AccountRemovalMode::Anonymize)->assertTooManyRequests();
    }

    /**
     * Envoyé depuis la fenêtre de la page du compte, un refus ramène à la
     * page de suppression, message sous le champ ; rien d'autre ne change.
     */
    public function test_a_refusal_from_the_account_page_leads_to_the_removal_page(): void
    {
        $target = $this->accountWithRole(Role::User);

        // remove() part de la page de suppression : envoi direct, ici.
        $this->from(route('admin.accounts.show', $target))
            ->followingRedirects()
            ->post(route('admin.accounts.remove.store', $target), [
                'mode' => AccountRemovalMode::Anonymize->value, 'email' => $target->email, 'password' => 'faux',
            ])
            ->assertOk()
            ->assertViewIs('admin.accounts.remove')
            ->assertSee('id="password-erreur"', false)
            ->assertSee('data-removal', false);
        $this->assertFalse($target->fresh()->isAnonymized());

        // Situation changée depuis l'ouverture de la fenêtre (mode annoncé périmé).
        $this->from(route('admin.accounts.show', $target))
            ->followingRedirects()
            ->post(route('admin.accounts.remove.store', $target), [
                'mode' => AccountRemovalMode::Delete->value, 'email' => $target->email, 'password' => self::PASSWORD,
            ])
            ->assertViewIs('admin.accounts.remove')
            ->assertSee(AccountActionRefused::removalOutdated()->getMessage());
        $this->assertNotNull($target->fresh());
        $this->assertFalse($target->fresh()->isAnonymized());
    }

    /**
     * 28 : au moins deux super administrateurs actifs doivent rester.
     */
    public function test_the_super_admin_quorum_is_enforced(): void
    {
        $target = User::query()->where('role', Role::SuperAdmin)->whereKeyNot($this->superAdmin->id)->sole();

        $this->remove($target, AccountRemovalMode::Anonymize)
            ->assertRedirect(route('admin.accounts.remove', $target))
            ->assertSessionHasErrors(['account' => AccountActionRefused::superAdminQuorum()->getMessage()]);
        $this->assertFalse($target->fresh()->isAnonymized());

        $this->accountWithRole(Role::SuperAdmin);
        $this->remove($target, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();
        $this->assertTrue($target->fresh()->isAnonymized());

        // Jamais activé : il ne compte pas parmi les actifs.
        $pending = User::factory()->superAdmin()->notActivated()->create();
        $this->remove($pending, AccountRemovalMode::Delete)->assertSessionHasNoErrors();
        $this->assertModelMissing($pending);
    }

    /**
     * 29 : jamais activé, aucune action : ligne, personne et liens supprimés ;
     * le journal garde ses entrées, sous le numéro du compte.
     */
    public function test_an_account_without_history_is_deleted_and_its_journal_kept(): void
    {
        $this->actingAsConfirmed($this->superAdmin)->post(route('admin.accounts.store'), [
            'last_name' => 'Martin', 'first_name' => 'Claire', 'email' => 'claire@example.test', 'role' => 'user',
        ])->assertSessionHasNoErrors();
        $account = User::query()->where('email', 'claire@example.test')->sole();
        $entries = AuditLog::query()->count();
        $created = AuditLog::query()->where('target_user_id', $account->id)->sole();
        $this->assertSame(1, $this->tokensFor('claire@example.test'));

        $this->get(route('admin.accounts.remove', $account))->assertOk()
            ->assertSee('supprimé définitivement')
            ->assertSee('fiche de ressource humaine, sans opération ni entrée RH, sera supprimée');
        $this->remove($account, AccountRemovalMode::Delete)
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHas('status', 'Compte supprimé.');

        $this->assertModelMissing($account);
        $this->assertDatabaseCount('people', 0);
        $this->assertSame(0, $this->tokensFor('claire@example.test'));

        // Entrée d'origine conservée : auteur, date et détails inchangés.
        $kept = $created->fresh();
        $this->assertNull($kept->target_user_id);
        $this->assertSame($this->superAdmin->id, $kept->actor_id);
        $this->assertEquals($created->created_at, $kept->created_at);
        $this->assertEquals(['role' => 'user', 'label' => "Compte n° {$account->id}"], $kept->metadata);

        // Plus « Personne supprimée » et « Compte supprimé », sans nom ni adresse.
        $this->assertSame($entries + 2, AuditLog::query()->count());
        $deleted = AuditLog::query()->where('event', AuditEvent::UserDeleted)->sole();
        $this->assertSame($this->superAdmin->id, $deleted->actor_id);
        $this->assertEquals(['id' => $account->id, 'label' => "Compte n° {$account->id}", 'role' => 'user'], $deleted->metadata);
        $this->assertSame(0, AuditLog::query()->where('metadata', 'like', '%laire%')->count());

        $this->get(route('admin.audit-log.index'))->assertOk()->assertSee("Compte n° {$account->id}");
    }

    /**
     * 29 : entrée sans détails à l'origine.
     */
    public function test_a_journal_entry_without_details_gets_the_account_number(): void
    {
        $account = User::factory()->notActivated()->create();
        $entry = AuditLog::factory()->create(['event' => AuditEvent::ActivationLinkResent, 'target_user_id' => $account->id, 'metadata' => null]);

        $this->remove($account, AccountRemovalMode::Delete)->assertSessionHasNoErrors();

        $this->assertSame(['label' => "Compte n° {$account->id}"], $entry->fresh()->metadata);
    }

    /**
     * 30 : tout historique impose l'anonymisation.
     */
    #[DataProvider('histories')]
    public function test_an_account_with_history_is_anonymized(string $case): void
    {
        $account = User::factory()->notActivated()->state(['role' => Role::User])->create();
        match ($case) {
            'activé' => $account->forceFill(['activated_at' => now()])->save(),
            'auteur' => AuditLog::factory()->create(['actor_id' => $account->id]),
            'a désactivé un compte' => User::factory()->create()->forceFill(['deactivated_at' => now(), 'deactivated_by' => $account->id])->save(),
            'opération' => $this->personOf($account, 1),
        };

        $this->get(route('admin.accounts.remove', $account))->assertOk()->assertSee('Anonymiser définitivement');
        $this->remove($account, AccountRemovalMode::Anonymize)
            ->assertRedirect(route('admin.accounts.show', $account))
            ->assertSessionHasNoErrors();

        $this->assertTrue($account->fresh()->isAnonymized());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function histories(): array
    {
        return ['activé' => ['activé'], 'auteur' => ['auteur'], 'a désactivé un compte' => ['a désactivé un compte'], 'opération' => ['opération']];
    }

    /**
     * 30 : données effacées, compte désactivé et fermé, journal intact.
     */
    public function test_anonymization_erases_the_identity_and_keeps_the_history(): void
    {
        $account = $this->accountWithRole(Role::Admin);
        $email = $account->email;
        $entry = AuditLog::factory()->create(['actor_id' => $account->id, 'target_user_id' => $account->id]);
        DB::table('sessions')->insert(['id' => 'session-test', 'user_id' => $account->id, 'payload' => '', 'last_activity' => time()]);
        DB::table('password_reset_tokens')->insert(['email' => $email, 'token' => 'x', 'created_at' => now()]);

        $this->remove($account, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();

        $account->refresh();
        $this->assertSame('Compte Anonymisé', $account->fullName());
        $this->assertSame("compte-{$account->id}@anonymise.invalid", $account->email);
        $this->assertFalse($account->isActive());
        // Plus aucun secret : ni mot de passe, ni double authentification.
        foreach (['password', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'] as $column) {
            $this->assertNull($account->getRawOriginal($column), $column);
        }
        $this->assertSame($this->superAdmin->id, $account->deactivated_by);
        $this->assertDatabaseMissing('sessions', ['id' => 'session-test']);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $email]);
        $this->assertEquals($entry->getAttributes(), $entry->fresh()->getAttributes());

        $logged = AuditLog::query()->where('event', AuditEvent::UserAnonymized)->sole();
        $this->assertSame([$this->superAdmin->id, $account->id], [$logged->actor_id, $logged->target_user_id]);
        $this->assertSame(['id' => $account->id], $logged->metadata);

        // Définitif : ni nouvelle suppression, ni réactivation.
        $this->get(route('admin.accounts.remove', $account))->assertRedirect(route('admin.accounts.show', $account));
        $this->remove($account, AccountRemovalMode::Anonymize)->assertSessionHasErrors('account');
        $this->actingAsConfirmed($this->superAdmin)->delete(route('admin.accounts.reactivate', $account))->assertSessionHasErrors('account');
    }

    /**
     * 30 : compte déjà désactivé, sans attendre 12 mois ; la désactivation
     * d'origine n'est pas réécrite.
     */
    public function test_a_deactivated_account_is_anonymized_at_once(): void
    {
        $other = $this->accountWithRole(Role::SuperAdmin);
        $account = $this->accountWithRole(Role::User);
        $account->forceFill(['deactivated_at' => now()->subDays(3)->startOfSecond(), 'deactivated_by' => $other->id])->save();

        $this->remove($account, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();

        $this->assertTrue($account->fresh()->isAnonymized());
        $this->assertEquals($account->deactivated_at, $account->fresh()->deactivated_at);
        $this->assertSame($other->id, $account->fresh()->deactivated_by);
    }

    /**
     * RH-13 : avec des opérations, personne conservée, inactive et sans nom ;
     * sans opération, personne supprimée.
     */
    public function test_rh13_the_person_is_kept_only_with_operations(): void
    {
        $planned = $this->accountWithRole(Role::User);
        $person = $this->personOf($planned, 2);
        $idle = $this->accountWithRole(Role::User);
        $unused = $this->personOf($idle);

        $this->get(route('admin.accounts.remove', $planned))->assertSee('ses 2 opérations sont conservées');
        $this->remove($planned, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();
        $this->remove($idle, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();

        $person->refresh();
        $this->assertSame("Anonymisé Personne n° {$person->id}", $person->fullName());
        $this->assertFalse($person->isActive());
        $this->assertSame(2, $person->operations()->count());
        $this->assertDatabaseCount('operations', 2);
        $this->assertModelMissing($unused);
        $this->assertSame(['id' => $unused->id, 'label' => "Personne n° {$unused->id}"], AuditLog::query()->where('event', AuditEvent::PersonDeleted)->sole()->metadata);
    }

    /**
     * 31 : situation changée depuis l'affichage, dans les deux sens ; rien
     * n'est fait, et la page annonce le nouveau mode.
     */
    public function test_a_changed_situation_is_refused(): void
    {
        $activated = User::factory()->create();
        $pending = User::factory()->notActivated()->create();

        foreach ([[$activated, AccountRemovalMode::Delete], [$pending, AccountRemovalMode::Anonymize]] as [$account, $mode]) {
            $this->remove($account, $mode)
                ->assertRedirect(route('admin.accounts.remove', $account))
                ->assertSessionHasErrors(['account' => AccountActionRefused::removalOutdated()->getMessage()]);
            $this->assertFalse($account->fresh()->isAnonymized());
        }

        // Opération affectée après l'affichage du mode « suppression ».
        $this->personOf($pending, 1);
        $this->remove($pending, AccountRemovalMode::Delete)->assertSessionHasErrors('account');
        $this->assertModelExists($pending);
    }

    /**
     * 31 : compte déjà supprimé (double envoi) : retour à la liste.
     */
    public function test_an_account_already_deleted_is_reported(): void
    {
        $account = User::factory()->notActivated()->create();
        $this->remove($account, AccountRemovalMode::Delete)->assertSessionHasNoErrors();

        $this->remove($account, AccountRemovalMode::Delete)
            ->assertRedirect(route('admin.accounts.index'))
            ->assertSessionHasErrors(['account' => "Ce compte n'existe plus."]);
        $this->get(route('admin.accounts.remove', $account))->assertRedirect(route('admin.accounts.index'));

        $this->expectExceptionObject(AccountActionRefused::missing());
        app(RemoveAccount::class)($account, AccountRemovalMode::Delete, $this->superAdmin);
    }

    /**
     * 26 : droits de l'auteur relus à l'écriture.
     *
     * @param  array<string, mixed>  $change
     */
    #[DataProvider('revocations')]
    public function test_an_actor_revoked_meanwhile_removes_nothing(array $change): void
    {
        $this->accountWithRole(Role::SuperAdmin);
        $target = User::factory()->notActivated()->create();
        User::query()->whereKey($this->superAdmin->id)->update($change);

        try {
            app(RemoveAccount::class)($target, AccountRemovalMode::Delete, $this->superAdmin);
            $this->fail('Auteur révoqué accepté.');
        } catch (AuthorizationException) {
            $this->assertModelExists($target);
        }
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function revocations(): array
    {
        return [
            'désactivé' => [['deactivated_at' => '2026-12-01 08:00:00']],
            'rétrogradé' => [['role' => 'admin']],
            'double authentification réinitialisée' => [['two_factor_confirmed_at' => null]],
        ];
    }

    /**
     * Tout ou rien : un échec en fin d'opération restaure l'ensemble.
     */
    public function test_a_failure_leaves_everything_unchanged(): void
    {
        $account = User::factory()->notActivated()->create();
        $person = $this->personOf($account);
        $entry = AuditLog::factory()->create(['target_user_id' => $account->id, 'metadata' => null]);
        DB::table('account_activation_tokens')->insert(['email' => $account->email, 'token' => 'x', 'created_at' => now()]);
        AuditLog::creating(function (AuditLog $log): void {
            if ($log->event === AuditEvent::UserDeleted) {
                throw new RuntimeException('Panne simulée.');
            }
        });

        try {
            app(RemoveAccount::class)($account, AccountRemovalMode::Delete, $this->superAdmin);
            $this->fail('Panne non remontée.');
        } catch (RuntimeException) {
            $this->assertModelExists($account);
            $this->assertModelExists($person);
            $this->assertSame($account->id, $entry->fresh()->target_user_id);
            $this->assertNull($entry->fresh()->metadata);
            $this->assertSame(1, $this->tokensFor($account->email));
        }
    }

    /**
     * Compte supprimé ou anonymisé entre la vérification du lien et
     * l'activation : lien invalide, aucun mot de passe enregistré.
     */
    #[DataProvider('modes')]
    public function test_an_activation_during_the_removal_does_nothing(AccountRemovalMode $mode): void
    {
        $account = User::factory()->notActivated()->create();
        if ($mode === AccountRemovalMode::Anonymize) {
            $this->personOf($account, 1);
        }
        $email = $account->email;
        $token = Password::broker(SendActivationLink::BROKER)->createToken($account);

        // Jeton lu et accepté par l'activation : la suppression passe juste après.
        $pending = true;
        DB::listen(function (QueryExecuted $query) use (&$pending, $account, $mode): void {
            if ($pending && str_starts_with($query->sql, 'select * from `account_activation_tokens`')) {
                $pending = false;
                app(RemoveAccount::class)($account, $mode, $this->superAdmin);
            }
        });

        $this->assertFalse(app(ActivateAccount::class)($email, $token, 'un-mot-de-passe-solide'));

        $this->assertFalse($pending);
        $this->assertNull($account->fresh()?->password);
        $this->assertNull($account->fresh()?->activated_at);
        $this->assertSame(0, AuditLog::query()->where('event', AuditEvent::UserActivated)->count());
    }

    /**
     * @return array<string, array{AccountRemovalMode}>
     */
    public static function modes(): array
    {
        return ['suppression' => [AccountRemovalMode::Delete], 'anonymisation' => [AccountRemovalMode::Anonymize]];
    }

    /**
     * Lien renvoyé pour un compte supprimé entre-temps : aucun jeton recréé.
     */
    public function test_resending_the_link_of_a_removed_account_creates_no_token(): void
    {
        $account = User::factory()->notActivated()->create();
        $this->remove($account, AccountRemovalMode::Delete)->assertSessionHasNoErrors();

        try {
            app(SendActivationLink::class)->resend($account, $this->superAdmin);
            $this->fail('Compte disparu non signalé.');
        } catch (AccountActionRefused $refusal) {
            $this->assertSame("Ce compte n'existe plus.", $refusal->getMessage());
        }
        $this->assertSame(0, $this->tokensFor($account->email));
    }

    /**
     * Renvoi annulé après la création du jeton : ni jeton, ni e-mail.
     */
    public function test_a_failed_resend_sends_no_email(): void
    {
        $this->withoutDefer();
        $account = User::factory()->notActivated()->create();
        AuditLog::creating(fn () => throw new RuntimeException('Panne simulée.'));

        try {
            app(SendActivationLink::class)->resend($account, $this->superAdmin);
            $this->fail('Panne non remontée.');
        } catch (RuntimeException) {
            $this->assertSame(0, $this->tokensFor($account->email));
            Notification::assertNothingSent();
        }
    }

    /**
     * Compte anonymisé, ou adresse corrigée, pendant que son titulaire
     * réinitialise ou choisit son mot de passe : refus, aucun mot de passe.
     */
    public function test_a_password_is_never_written_on_an_account_changed_meanwhile(): void
    {
        $account = $this->accountWithRole(Role::User);
        $read = $account->fresh();
        $this->remove($account, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();

        try {
            app(ResetUserPassword::class)->reset($read, ['password' => 'un-mot-de-passe-solide', 'password_confirmation' => 'un-mot-de-passe-solide']);
            $this->fail('Réinitialisation acceptée.');
        } catch (ValidationException) {
            $this->assertNull($account->fresh()->password);
        }

        $pending = User::factory()->notActivated()->create();
        $email = $pending->email;
        $token = Password::broker(SendActivationLink::BROKER)->createToken($pending);
        DB::listen(function (QueryExecuted $query) use ($pending): void {
            if (str_starts_with($query->sql, 'select * from `account_activation_tokens`')) {
                DB::update('update users set email = ? where id = ?', ['corrigee@example.test', $pending->id]);
            }
        });
        $this->assertFalse(app(ActivateAccount::class)($email, $token, 'un-mot-de-passe-solide'));
        $this->assertNull($pending->fresh()->password);
    }

    /**
     * Même saisie forgée que sur la page de suppression : pas d'erreur 500.
     */
    public function test_a_forged_current_password_is_refused_when_changing_password(): void
    {
        $this->put('/user/password', ['current_password' => ['x'], 'password' => 'un-mot-de-passe-solide', 'password_confirmation' => 'un-mot-de-passe-solide'])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');
    }

    /**
     * L'adresse d'un compte supprimé ou anonymisé peut resservir.
     */
    public function test_the_email_can_be_used_again(): void
    {
        $account = $this->accountWithRole(Role::User);
        $email = $account->email;
        $this->remove($account, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();

        $this->actingAsConfirmed($this->superAdmin)->post(route('admin.accounts.store'), [
            'last_name' => 'Martin', 'first_name' => 'Claire', 'email' => $email, 'role' => 'user',
        ])->assertSessionHasNoErrors();
    }

    private function personOf(User $account, int $operations = 0): Person
    {
        $person = Person::factory()->linkedTo($account)->create();
        Operation::factory()->count($operations)->create()->each(fn (Operation $operation) => $operation->people()->attach($person));

        return $person;
    }

    private function tokensFor(string $email): int
    {
        return collect(config('auth.passwords'))->pluck('table')->unique()
            ->sum(fn (string $table): int => DB::table($table)->where('email', $email)->count());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function remove(User $account, AccountRemovalMode $mode, array $data = []): TestResponse
    {
        return $this->from(route('admin.accounts.remove', $account))->post(route('admin.accounts.remove.store', $account), [
            'mode' => $mode->value, 'email' => $account->email, 'password' => self::PASSWORD, ...$data,
        ]);
    }

    /**
     * HR-9 (LK7, RH-M2) : anonymiser un compte supprime les entrées RH de sa
     * personne, passées et à venir ; ses opérations et les entrées des autres
     * restent, et le journal n'en dit rien.
     */
    public function test_hr9_anonymizing_an_account_deletes_its_hr_entries(): void
    {
        $account = $this->accountWithRole(Role::User);
        $person = $this->personOf($account, 1);
        $today = HalfDay::today();
        HrEntry::factory()->for($person)->between($today - 60, $today - 58)->create();
        HrEntry::factory()->for($person)->between($today + 60, $today + 64)->create();
        $other = HrEntry::factory()->create();

        $this->get(route('admin.accounts.remove', $account))->assertOk()
            ->assertSee('Entrées RH : ses 2 entrées (congés, absences…) sont supprimées définitivement')
            ->assertSee('son opération est conservée');

        $this->remove($account, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();

        $this->assertTrue($account->fresh()->isAnonymized());
        $this->assertSame(0, $person->hrEntries()->count());
        $this->assertSame(1, $person->operations()->count());
        $this->assertModelExists($other);
        $this->assertSame(['id' => $account->id], AuditLog::query()->where('event', AuditEvent::UserAnonymized)->sole()->metadata);
        $this->assertDatabaseMissing('audit_logs', ['event' => AuditEvent::HrEntryDeleted->value]);
    }

    /**
     * HR-9 (LK7) : une personne qui n'a que des entrées RH impose toujours
     * l'anonymisation ; sa fiche reste, inactive et sans nom.
     */
    public function test_hr9_a_person_with_only_hr_entries_is_anonymized_and_loses_them(): void
    {
        $account = User::factory()->notActivated()->state(['role' => Role::User])->create();
        $person = $this->personOf($account);
        $this->assertSame(AccountRemovalMode::Delete, RemoveAccount::modeFor($account->fresh()));

        $entry = HrEntry::factory()->for($person)->create();
        $this->assertSame(AccountRemovalMode::Anonymize, RemoveAccount::modeFor($account->fresh()));
        $this->get(route('admin.accounts.remove', $account))->assertOk()
            ->assertSee('Entrées RH : son entrée (congé, absence…) est supprimée définitivement');

        $this->remove($account, AccountRemovalMode::Anonymize)->assertSessionHasNoErrors();

        $this->assertModelMissing($entry);
        $this->assertSame("Anonymisé Personne n° {$person->id}", $person->fresh()->fullName());
        $this->assertFalse($person->fresh()->isActive());
    }
}
