<?php

namespace Tests\Feature\People;

use App\Actions\Accounts\CreateAccount;
use App\Actions\Settings\MergePerson;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Exceptions\SettingsItemMissing;
use App\Http\Requests\Admin\StoreAccountRequest;
use App\Http\Requests\Settings\MergePersonRequest;
use App\Models\AuditLog;
use App\Models\HrCategory;
use App\Models\HrEntry;
use App\Models\Operation;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Doublons entre personnes saisies à la main et personnes liées (LR9, LR10 ;
 * ADR 0014) : critères RH-11 (prévention) et RH-12 (fusion).
 */
class DuplicatePersonTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->superAdmin = $this->accountWithRole(Role::SuperAdmin);
        $this->actingAsConfirmed($this->superAdmin);
    }

    /**
     * RH-11 : rien n'est créé avant le choix ; lier est proposé par défaut,
     * sans tenir compte de la casse ni des accents.
     */
    public function test_rh11_a_manual_homonym_is_offered_before_creating_the_account(): void
    {
        $manual = $this->manualPerson(2);

        $this->submit(['first_name' => 'BRICE'])->assertSessionHasErrors(['person' => StoreAccountRequest::PERSON_CHOICE_MESSAGE]);

        $this->assertDatabaseMissing('users', ['email' => 'brice@example.test']);
        $this->assertDatabaseCount('people', 1);

        $html = $this->get(route('admin.accounts.create'))->assertOk()
            ->assertSee('2 opérations conservées')
            ->assertSee('Créer une nouvelle personne')
            ->getContent();
        $this->assertMatchesRegularExpression('/name="person" value="'.$manual->id.'"[^>]*\schecked/', $html);
        $this->assertSame(1, preg_match_all('/type="radio"[^>]*\schecked/', $html));
    }

    /**
     * RH-11 : la personne existante est liée et garde ses opérations.
     */
    public function test_rh11_linking_keeps_the_existing_person_and_its_operations(): void
    {
        $manual = $this->manualPerson(2);
        $operations = $manual->operations()->pluck('operations.id')->all();

        $this->submit(['last_name' => 'Gattepaille', 'person' => (string) $manual->id])->assertSessionHasNoErrors();

        $person = Person::query()->sole();
        $this->assertTrue($person->is($manual));
        $this->assertSame(User::query()->where('email', 'brice@example.test')->sole()->id, $person->user_id);
        $this->assertSame('Gattepaille Brice', $person->fullName());
        $this->assertEqualsCanonicalizing($operations, $person->operations()->pluck('operations.id')->all());

        $entry = AuditLog::query()->where('event', AuditEvent::PersonLinked)->sole();
        $this->assertEquals(['id' => $person->id, 'label' => "Personne n° {$person->id}"], $entry->metadata);
        $this->assertSame(0, AuditLog::query()->where('event', AuditEvent::PersonCreated)->count());
    }

    /**
     * RH-11 : vrai homonyme, une seconde personne est créée.
     */
    public function test_rh11_a_new_person_can_still_be_created(): void
    {
        $manual = $this->manualPerson(1);

        $this->submit(['person' => "new:{$manual->id}"])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('people', 2);
        $this->assertNull($manual->fresh()->user_id);
        $this->assertSame(1, $manual->operations()->count());
    }

    /**
     * RH-11 : « nouvelle personne » ne vaut que pour les homonymes affichés.
     */
    public function test_rh11_the_choice_is_asked_again_when_the_homonyms_changed(): void
    {
        $first = $this->manualPerson();
        $this->manualPerson();

        $this->submit(['person' => "new:{$first->id}"])->assertSessionHasErrors(['person' => StoreAccountRequest::PERSON_CHOICE_MESSAGE]);
        $this->assertDatabaseMissing('users', ['email' => 'brice@example.test']);
    }

    /**
     * RH-11 : une personne d'un autre nom, déjà liée ou disparue est refusée.
     */
    #[DataProvider('unavailablePeople')]
    public function test_rh11_an_unavailable_person_is_refused(string $case): void
    {
        $id = match ($case) {
            'autre nom' => Person::factory()->create(['last_name' => 'Durand', 'first_name' => 'Zoé'])->id,
            'liée' => $this->linkedPerson()->id,
            'disparue' => 999_999,
        };

        $this->submit(['person' => (string) $id])->assertSessionHasErrors(['person' => StoreAccountRequest::PERSON_UNAVAILABLE_MESSAGE]);
        $this->assertDatabaseMissing('users', ['email' => 'brice@example.test']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function unavailablePeople(): array
    {
        return ['autre nom' => ['autre nom'], 'liée' => ['liée'], 'disparue' => ['disparue']];
    }

    /**
     * RH-11 : personne liée, renommée ou supprimée entre la validation et
     * l'écriture ; ni compte, ni lien remplacé.
     */
    public function test_rh11_the_person_is_checked_again_when_the_account_is_saved(): void
    {
        $linked = $this->linkedPerson();
        $renamed = Person::factory()->create(['last_name' => 'Durand', 'first_name' => 'Zoé']);

        foreach ([$linked->id, $renamed->id, 999_999] as $id) {
            try {
                app(CreateAccount::class)(
                    ['last_name' => 'GATTEPAILLE', 'first_name' => 'Brice', 'email' => 'brice@example.test'], Role::User, $this->superAdmin, $id,
                );
                $this->fail('Personne indisponible non signalée.');
            } catch (ValidationException $exception) {
                $this->assertSame(['person' => [StoreAccountRequest::PERSON_UNAVAILABLE_MESSAGE]], $exception->errors());
            }
        }

        $this->assertDatabaseMissing('users', ['email' => 'brice@example.test']);
        $this->assertSame($linked->user_id, $linked->fresh()->user_id);
        $this->assertNull($renamed->fresh()->user_id);
    }

    /**
     * RH-11 : ni question ni lien pour un super administrateur, ni quand le
     * seul homonyme est déjà lié à un autre compte.
     */
    public function test_rh11_no_choice_when_nothing_can_be_linked(): void
    {
        $this->linkedPerson();
        $this->submit()->assertSessionHasNoErrors();
        $this->assertDatabaseCount('people', 2);

        $manual = $this->manualPerson();
        $this->submit(['email' => 'super@example.test', 'role' => 'super_admin', 'person' => (string) $manual->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['email' => 'super@example.test']);
        $this->assertNull($manual->fresh()->user_id);
    }

    /**
     * RH-12 : opérations transférées, fiche supprimée, aucune opération perdue.
     */
    #[DataProvider('roles')]
    public function test_rh12_merging_moves_operations_then_deletes_the_manual_person(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));
        $manual = $this->manualPerson(2);
        $linked = $this->linkedPerson();
        // Opération commune aux deux fiches, et opération étrangère à la fusion.
        $shared = Operation::factory()->create()->fresh();
        $shared->people()->sync([$manual->id, $linked->id]);
        $other = Operation::factory()->create()->fresh();
        $moved = $manual->operations()->pluck('operations.id')->all();

        $this->merge($manual, $linked)
            ->assertRedirect(route('settings.people.index'))
            ->assertSessionHas('status', 'Fiches fusionnées. 3 opérations réaffectées.');

        $this->assertModelMissing($manual);
        $this->assertDatabaseCount('operations', 4);
        $this->assertEqualsCanonicalizing($moved, $linked->operations()->pluck('operations.id')->all());
        $this->assertDatabaseCount('operation_person', 3);
        // Fenêtre « Opération » ouverte avant la fusion : version périmée.
        $this->assertSame($shared->version + 1, $shared->fresh()->version);
        $this->assertSame($other->version, $other->fresh()->version);

        $entry = AuditLog::query()->where('event', AuditEvent::PersonMerged)->sole();
        $this->assertEquals([
            'id' => $manual->id,
            'label' => "Personne n° {$manual->id}",
            'merged_into' => "Personne n° {$linked->id}",
            'moved_operations' => 3,
        ], $entry->metadata);
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function roles(): array
    {
        return ['super administrateur' => [Role::SuperAdmin], 'administrateur' => [Role::Admin], 'utilisateur' => [Role::User]];
    }

    /**
     * RH-12 : une fenêtre « Opération » ouverte avant la fusion est périmée.
     */
    public function test_rh12_an_operation_window_opened_before_the_merge_is_stale(): void
    {
        $manual = $this->manualPerson(1);
        $linked = $this->linkedPerson();
        $opened = $manual->operations()->sole();

        $this->merge($manual, $linked)->assertSessionHasNoErrors();

        $this->putJson(route('planning.operations.update', $opened), [
            'start' => $opened->start_half_day, 'end' => $opened->end_half_day, 'version' => $opened->version, 'people' => [],
        ])->assertConflict();
        $this->assertSame([$linked->id], $opened->people()->pluck('people.id')->all());
    }

    /**
     * RH-12 : cible manuelle, inactive, absente ou identique refusée, sans effet.
     */
    public function test_rh12_only_an_active_linked_person_can_receive_the_operations(): void
    {
        $manual = $this->manualPerson(1);
        $inactive = $this->linkedPerson();
        $inactive->user->forceFill(['deactivated_at' => now()])->save();

        foreach ([$this->manualPerson()->id, $inactive->id, 999_999, $manual->id, '', ['x']] as $target) {
            $this->post(route('settings.people.merge.store', $manual), ['target' => $target])
                ->assertSessionHasErrors(['target' => MergePersonRequest::UNAVAILABLE_TARGET_MESSAGE]);
            $this->get(route('settings.people.merge', $manual))->assertOk();
        }

        $this->assertSame(1, $manual->operations()->count());
        $this->assertSame(0, AuditLog::query()->where('event', AuditEvent::PersonMerged)->count());
    }

    /**
     * RH-12 : une personne liée n'est jamais la fiche supprimée.
     */
    public function test_rh12_a_linked_person_cannot_be_merged_away(): void
    {
        $linked = $this->linkedPerson();
        $target = $this->linkedPerson();

        $this->get(route('settings.people.merge', $linked))->assertRedirect(route('settings.people.index'))->assertSessionHas('error');
        $this->merge($linked, $target)->assertRedirect(route('settings.people.index'))->assertSessionHas('error');
        $this->assertModelExists($linked);
    }

    /**
     * RH-12 : fiche supprimée par un autre utilisateur avant l'écriture (QA9).
     */
    public function test_rh12_a_person_deleted_meanwhile_is_reported(): void
    {
        $manual = $this->manualPerson();
        $linked = $this->linkedPerson();
        Person::query()->whereKey($manual->id)->delete();

        $this->merge($manual, $linked)->assertRedirect(route('settings.people.index'))->assertSessionHas('error', SettingsItemMissing::MESSAGE);

        $this->expectException(SettingsItemMissing::class);
        app(MergePerson::class)($manual, $linked->id, $this->superAdmin);
    }

    /**
     * RH-12 : l'action n'est proposée que sur les fiches manuelles, quand une
     * personne liée active existe ; l'homonyme est présélectionné.
     */
    public function test_rh12_the_action_is_offered_and_the_homonym_preselected(): void
    {
        $manual = $this->manualPerson();
        $this->get(route('settings.people.index'))->assertDontSee('Fusionner GATTEPAILLE Brice');

        Person::factory()->linkedTo($this->accountWithRole(Role::User))->create(['last_name' => 'Aubert', 'first_name' => 'Luc']);
        $linked = $this->linkedPerson();

        $this->get(route('settings.people.index'))
            ->assertSee(route('settings.people.merge', $manual))
            ->assertDontSee(route('settings.people.merge', $linked));
        $this->assertMatchesRegularExpression(
            '/value="'.$linked->id.'"\s+selected/',
            $this->get(route('settings.people.merge', $manual))->assertOk()->getContent(),
        );

        // Deux homonymes liés : aucun n'est présélectionné, le numéro les distingue.
        $second = $this->linkedPerson();
        $html = $this->get(route('settings.people.merge', $manual))
            ->assertSee("personne n° {$linked->id}")
            ->assertSee("personne n° {$second->id}")
            ->getContent();
        $this->assertDoesNotMatchRegularExpression('/value="\d+"\s+selected/', $html);
    }

    private function manualPerson(int $operations = 0): Person
    {
        $person = Person::factory()->create(['last_name' => 'GATTEPAILLE', 'first_name' => 'Brice']);
        Operation::factory()->count($operations)->create()->each(fn (Operation $operation) => $operation->people()->attach($person));

        return $person;
    }

    private function linkedPerson(): Person
    {
        return Person::factory()->linkedTo($this->accountWithRole(Role::User))->create(['last_name' => 'GATTEPAILLE', 'first_name' => 'Brice']);
    }

    /**
     * @param  array<string, string>  $data
     */
    private function submit(array $data = []): TestResponse
    {
        return $this->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), [
            'last_name' => 'GATTEPAILLE', 'first_name' => 'Brice', 'email' => 'brice@example.test', 'role' => 'admin', ...$data,
        ]);
    }

    private function merge(Person $person, Person $target): TestResponse
    {
        return $this->post(route('settings.people.merge.store', $person), ['target' => $target->id]);
    }

    /**
     * HR-9 (LK4, LK7) : la fusion transfère les entrées RH, même si elles en
     * chevauchent une de la cible ; leur nombre n'est pas journalisé (LK8).
     */
    public function test_hr9_merging_moves_hr_entries(): void
    {
        $manual = $this->manualPerson();
        $target = $this->linkedPerson();
        $moved = HrEntry::factory()->for($manual)->between(100, 104)->create();
        $kept = HrEntry::factory()->for($target)->between(102, 106)->create();

        $this->get(route('settings.people.merge', $manual))->assertOk()->assertSee('(1 entrée RH)')
            // Pas de décompte des absences des autres personnes (audit, RH-L2).
            ->assertSee("personne n° {$target->id} (0 opération)");
        $this->merge($manual, $target)->assertSessionHas('status', 'Fiches fusionnées. 1 entrée RH réaffectée.');

        $this->assertSame([$target->id, 2], [$moved->fresh()->person_id, $moved->fresh()->version]);
        $this->assertSame(1, $kept->fresh()->version);
        $this->assertModelMissing($manual);
        $this->assertStringNotContainsString('RH', json_encode(AuditLog::query()->latest('id')->first()->metadata, JSON_UNESCAPED_UNICODE));

        // Fenêtre ouverte avant la fusion : périmée. La catégorie reste modifiable sans toucher à la période.
        $data = ['hr_category_id' => HrCategory::factory()->create()->id, 'start' => 100, 'end' => 104];
        $this->putJson(route('planning.hr-entries.update', $moved), [...$data, 'version' => 1])->assertConflict();
        $this->putJson(route('planning.hr-entries.update', $moved), [...$data, 'version' => 2])->assertOk();
        $this->putJson(route('planning.hr-entries.update', $moved), [...$data, 'end' => 103, 'version' => 3])->assertUnprocessable();
    }

    /** HR-9 : l'homonyme proposé à la création d'un compte annonce ses entrées. */
    public function test_hr9_the_offered_homonym_mentions_its_hr_entries(): void
    {
        HrEntry::factory()->for($this->manualPerson(1))->create();

        $this->submit()->assertSessionHasErrors('person');

        $this->get(route('admin.accounts.create'))->assertOk()->assertSee('1 opération et 1 entrée RH conservées');
    }
}
