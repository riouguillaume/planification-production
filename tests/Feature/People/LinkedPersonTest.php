<?php

namespace Tests\Feature\People;

use App\Actions\Accounts\AnonymizeDeactivatedAccounts;
use App\Actions\Accounts\CreateSuperAdmin;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Http\Requests\Planning\UpdateOperationRequest;
use App\Models\AuditLog;
use App\Models\Operation;
use App\Models\Person;
use App\Models\User;
use App\Support\HalfDay;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Ressource humaine liée à un compte (spécification 002, E14 bis révisée et
 * section 19 ; ADR 0014) : critères RH-1 à RH-9. La reprise (RH-10) est
 * vérifiée par LinkedPersonBackfillTest.
 */
class LinkedPersonTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        // Deux autres super administrateurs actifs : la règle des deux (C7) n'intervient pas.
        $this->superAdmin = $this->accountWithRole(Role::SuperAdmin);
        $this->accountWithRole(Role::SuperAdmin);
        $this->actingAsConfirmed($this->superAdmin);
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function plannedRoles(): array
    {
        return ['administrateur' => [Role::Admin], 'utilisateur' => [Role::User]];
    }

    /**
     * RH-1 : la personne apparaît avec le compte, avant même son activation.
     */
    #[DataProvider('plannedRoles')]
    public function test_rh1_creating_an_account_creates_its_person(Role $role): void
    {
        $account = $this->createAccount($role);

        $person = Person::query()->sole();
        $this->assertSame($account->id, $person->user_id);
        $this->assertSame('Martin Claire', $person->fullName());
        $this->assertTrue($person->isActive());
        $this->assertSame([$person->id], $this->windowPeople());

        $entry = AuditLog::query()->where('event', AuditEvent::PersonCreated)->sole();
        $this->assertSame($this->superAdmin->id, $entry->actor_id);
        // QA15 : ni nom, ni lien vers le compte.
        $this->assertNull($entry->target_user_id);
        $this->assertEquals(['id' => $person->id, 'label' => "Personne n° {$person->id}"], $entry->metadata);
    }

    /**
     * RH-2 : aucune personne pour un super administrateur, par l'écran, par
     * l'installation ou par la commande.
     */
    public function test_rh2_a_super_admin_has_no_person(): void
    {
        $this->createAccount(Role::SuperAdmin);
        $this->assertDatabaseCount('people', 0);

        User::query()->update(['role' => Role::User]);
        app(CreateSuperAdmin::class)->first(['last_name' => 'Petit', 'first_name' => 'Ana', 'email' => 'ana@example.test'], 'un-mot-de-passe-solide');
        $this->assertDatabaseHas('users', ['email' => 'ana@example.test', 'role' => 'super_admin']);
        app(CreateSuperAdmin::class)(['last_name' => 'Roy', 'first_name' => 'Luc', 'email' => 'luc@example.test'], 'un-mot-de-passe-solide');
        $this->assertDatabaseHas('users', ['email' => 'luc@example.test', 'role' => 'super_admin']);
        $this->assertDatabaseCount('people', 0);
    }

    /**
     * RH-1 : compte et personne sont créés ensemble ou pas du tout.
     */
    public function test_rh1_a_refused_account_creates_no_person(): void
    {
        $existing = $this->accountWithRole(Role::User);

        $this->post(route('admin.accounts.store'), [
            'last_name' => 'Martin', 'first_name' => 'Claire', 'email' => $existing->email, 'role' => 'user',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('people', 0);
    }

    /**
     * RH-3 : désactivation, personne et affectations conservées, plus
     * proposée ; réactivation, de nouveau proposée.
     */
    public function test_rh3_deactivation_keeps_the_person_inactive_until_reactivation(): void
    {
        [$account, $person] = $this->linkedAccount();
        $operation = $this->operationWith($person);

        $this->post(route('admin.accounts.deactivate', $account))->assertSessionHasNoErrors();

        $this->assertFalse($person->fresh()->isActive());
        $this->assertDatabaseHas('operation_person', ['operation_id' => $operation->id, 'person_id' => $person->id]);

        $this->delete(route('admin.accounts.reactivate', $account))->assertSessionHasNoErrors();

        $this->assertTrue($person->fresh()->isActive());
        $this->assertDatabaseCount('people', 1);
    }

    /**
     * RH-4 : promotion puis rétrogradation, même personne.
     */
    public function test_rh4_promotion_hides_the_person_and_demotion_restores_it(): void
    {
        [$account, $person] = $this->linkedAccount();
        $operation = $this->operationWith($person);

        $this->changeRole($account, Role::SuperAdmin);
        $this->assertFalse($person->fresh()->isActive());
        $this->assertDatabaseHas('operation_person', ['operation_id' => $operation->id, 'person_id' => $person->id]);

        $this->changeRole($account, Role::Admin);
        $this->assertTrue($person->fresh()->isActive());

        // Administrateur vers utilisateur : sans effet.
        $this->changeRole($account, Role::User);
        $this->assertTrue($person->fresh()->isActive());
        $this->assertDatabaseCount('people', 1);
    }

    /**
     * RH-4 : un super administrateur d'origine n'a pas de personne ; sa
     * rétrogradation la crée.
     */
    public function test_rh4_demoting_an_original_super_admin_creates_its_person(): void
    {
        $account = $this->accountWithRole(Role::SuperAdmin);

        $this->changeRole($account, Role::User);

        $this->assertSame($account->fullName(), $account->person->first_name.' '.$account->person->last_name);
        $this->assertTrue($account->person->isActive());
    }

    /**
     * RH-5 : une personne inactive ne peut plus être ajoutée ; déjà affectée,
     * elle ne bloque pas l'enregistrement et peut être retirée.
     */
    public function test_rh5_an_inactive_person_is_refused_unless_already_assigned(): void
    {
        [$account, $person] = $this->linkedAccount();
        $manual = Person::factory()->create();
        $assigned = $this->operationWith($person);
        $other = Operation::factory()->create()->fresh();
        $account->forceFill(['deactivated_at' => now()])->save();

        $this->assign($other, [$manual->id, $person->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['people' => UpdateOperationRequest::INACTIVE_PEOPLE_MESSAGE]);
        $this->assertSame([], $other->people()->pluck('people.id')->all());

        $this->assign($assigned->fresh(), [$person->id, $manual->id])
            ->assertOk()
            ->assertJsonPath('operation.people', [$person->id, $manual->id]);
        $this->assign($assigned->fresh(), [$manual->id])
            ->assertOk()
            ->assertJsonPath('operation.people', [$manual->id]);
        $this->assign($assigned->fresh(), [$manual->id, $person->id])->assertUnprocessable();
    }

    /**
     * RH-5 : même refus quand l'inactivité vient d'une promotion.
     */
    public function test_rh5_a_person_promoted_to_super_admin_is_refused(): void
    {
        [$account, $person] = $this->linkedAccount();
        $this->changeRole($account, Role::SuperAdmin);

        $this->assign(Operation::factory()->create()->fresh(), [$person->id])
            ->assertJsonValidationErrors(['people' => UpdateOperationRequest::INACTIVE_PEOPLE_MESSAGE]);
    }

    /**
     * RH-6 : la frise ne reçoit une personne inactive que si une opération
     * de la période la cite, signalée comme telle.
     */
    public function test_rh6_the_window_lists_an_inactive_person_only_when_assigned_in_the_period(): void
    {
        [$account, $person] = $this->linkedAccount();
        $manual = Person::factory()->create(['last_name' => 'Zola', 'first_name' => 'Luc']);
        $account->forceFill(['deactivated_at' => now()])->save();

        $this->assertSame([$manual->id], $this->windowPeople());

        $this->operationWith($person);

        $this->getJson(route('planning.window'))->assertJsonPath('people', [
            ['id' => $person->id, 'last_name' => 'Martin', 'first_name' => 'Claire', 'active' => false],
            ['id' => $manual->id, 'last_name' => 'Zola', 'first_name' => 'Luc', 'active' => true],
        ]);
    }

    /**
     * RH-7 : le nom vient du compte ; le paramétrage ne le change pas.
     */
    public function test_rh7_the_name_follows_the_account_and_is_locked_in_the_settings(): void
    {
        [$account, $person] = $this->linkedAccount();

        $this->put(route('admin.accounts.update', $account), [
            'last_name' => 'Durand', 'first_name' => 'Claire', 'email' => $account->email,
        ])->assertSessionHasNoErrors();
        $this->assertSame('Durand Claire', $person->fresh()->fullName());

        $entry = AuditLog::query()->where('event', AuditEvent::PersonUpdated)->sole();
        $this->assertEquals(['id' => $person->id, 'label' => "Personne n° {$person->id}", 'fields' => 'last_name'], $entry->metadata);

        // Changer seulement l'adresse ne touche pas la personne.
        $this->put(route('admin.accounts.update', $account), [
            'last_name' => 'Durand', 'first_name' => 'Claire', 'email' => 'nouvelle@example.test',
        ])->assertSessionHasNoErrors();
        $this->assertSame(1, AuditLog::query()->where('event', AuditEvent::PersonUpdated)->count());

        $message = 'Cette personne est liée à un compte : son nom se modifie dans la gestion des comptes.';
        $this->get(route('settings.people.edit', $person))
            ->assertRedirect(route('settings.people.index'))->assertSessionHas('error', $message);
        $this->put(route('settings.people.update', $person), ['last_name' => 'Pirate', 'first_name' => 'X'])
            ->assertRedirect(route('settings.people.index'))->assertSessionHas('error', $message);
        $this->assertSame('Durand Claire', $person->fresh()->fullName());
    }

    /**
     * RH-8 : suppression refusée tant que la personne est active, puis tant
     * qu'elle est affectée ; la réactivation du compte la recrée.
     */
    public function test_rh8_a_linked_person_is_deleted_only_when_inactive_and_unassigned(): void
    {
        [$account, $person] = $this->linkedAccount();
        $operation = $this->operationWith($person);

        $this->delete(route('settings.people.destroy', $person))
            ->assertSessionHas('error', 'Cette personne est liée à un compte actif : elle ne peut pas être supprimée.');

        $this->post(route('admin.accounts.deactivate', $account));
        $this->delete(route('settings.people.destroy', $person))
            ->assertSessionHas('error', 'Cette personne est affectée à 1 opération : elle ne peut pas être supprimée.');
        $this->assertModelExists($person);

        $operation->people()->detach();
        $this->delete(route('settings.people.destroy', $person))->assertSessionHas('status', 'Personne supprimée.');
        $this->assertModelMissing($person);
        $this->assertModelExists($account);

        $this->delete(route('admin.accounts.reactivate', $account))->assertSessionHasNoErrors();
        $this->assertTrue($account->person()->sole()->isActive());
    }

    /**
     * RH-9 : l'anonymisation du compte efface aussi le nom de la personne,
     * sans toucher à ses affectations ni aux homonymes saisis à la main.
     */
    public function test_rh9_anonymizing_the_account_anonymizes_its_person(): void
    {
        [$account, $person] = $this->linkedAccount();
        $homonym = Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);
        $this->operationWith($person);
        $account->forceFill(['deactivated_at' => now()->subMonths(13)])->save();

        $this->assertSame(1, app(AnonymizeDeactivatedAccounts::class)());

        $this->assertSame("Anonymisé Personne n° {$person->id}", $person->fresh()->fullName());
        $this->assertFalse($person->fresh()->isActive());
        $this->assertDatabaseCount('operation_person', 1);
        $this->assertSame('Martin Claire', $homonym->fresh()->fullName());
    }

    /**
     * Doublon : aucune fusion avec une personne déjà saisie à la main.
     */
    public function test_a_manual_homonym_is_neither_merged_nor_modified(): void
    {
        $manual = Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);

        $account = $this->createAccount(Role::User);

        $this->assertDatabaseCount('people', 2);
        $this->assertNull($manual->fresh()->user_id);
        $this->assertNotSame($manual->id, $account->person->id);
    }

    /**
     * Paramétrage : inactives à part, actions limitées pour une personne liée.
     */
    public function test_the_settings_list_separates_inactive_people_and_limits_actions(): void
    {
        [$account, $linked] = $this->linkedAccount();
        $manual = Person::factory()->create(['last_name' => 'Zola', 'first_name' => 'Luc']);

        $this->get(route('settings.people.index'))
            ->assertOk()
            ->assertDontSee('Personnes inactives')
            ->assertSee('Liée à un compte')
            ->assertDontSee('Modifier Martin Claire')
            ->assertDontSee('Supprimer Martin Claire')
            ->assertSee(route('settings.people.edit', $manual));

        $account->forceFill(['deactivated_at' => now()])->save();

        $this->get(route('settings.people.index'))
            ->assertSeeInOrder(['Personnes actives', 'Zola', 'Personnes inactives', 'Martin'])
            // Page ouverte à tous les rôles : la raison n'y figure pas.
            ->assertDontSee('désactivé')
            ->assertDontSee('Modifier Martin Claire')
            ->assertSee('Supprimer Martin Claire');
    }

    /**
     * Schéma : une seule personne par compte ; un compte lié ne se supprime pas (P9).
     */
    public function test_the_database_enforces_the_link(): void
    {
        [$account] = $this->linkedAccount();

        $refused = 0;
        foreach ([fn () => Person::factory()->linkedTo($account)->create(), fn () => $account->delete()] as $attempt) {
            try {
                $attempt();
            } catch (QueryException) {
                $refused++;
            }
        }

        $this->assertSame(2, $refused);
    }

    private function createAccount(Role $role): User
    {
        $this->post(route('admin.accounts.store'), [
            'last_name' => 'Martin', 'first_name' => 'Claire', 'email' => 'claire@example.test', 'role' => $role->value,
        ])->assertSessionHasNoErrors();

        return User::query()->where('email', 'claire@example.test')->sole();
    }

    /**
     * @return array{User, Person}
     */
    private function linkedAccount(): array
    {
        $account = User::factory()->withTwoFactor()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);

        return [$account, Person::factory()->linkedTo($account)->create()];
    }

    private function changeRole(User $account, Role $role): void
    {
        $this->put(route('admin.accounts.role.update', $account), ['role' => $role->value])->assertSessionHasNoErrors();
        $this->assertSame($role, $account->fresh()->role);
    }

    private function operationWith(Person $person): Operation
    {
        $operation = Operation::factory()->between(HalfDay::today(), HalfDay::today() + 2)->create();
        $operation->people()->attach($person);

        return $operation;
    }

    /**
     * @param  list<int>  $people
     */
    private function assign(Operation $operation, array $people): TestResponse
    {
        return $this->putJson(route('planning.operations.update', $operation), [
            'start' => $operation->start_half_day,
            'end' => $operation->end_half_day,
            'version' => $operation->version,
            'people' => $people,
        ]);
    }

    /**
     * @return list<int>
     */
    private function windowPeople(): array
    {
        return $this->getJson(route('planning.window'))->assertOk()->json('people.*.id');
    }
}
