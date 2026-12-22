<?php

namespace Tests\Feature\Settings;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Personnes (spécification 002, lot A) : critères A-13 à A-16, et A-23 et
 * A-26 pour les personnes. A-22 (refus pour une personne affectée) est
 * couvert au lot E par AssignedResourceDeletionTest.
 */
class PersonTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->accountWithRole(Role::User);
        $this->actingAs($this->user);
    }

    public function test_a13_person_is_created_with_last_name_and_first_name(): void
    {
        $this->post(route('settings.people.store'), ['last_name' => '  Martin ', 'first_name' => ' Claire'])
            ->assertRedirect(route('settings.people.index'))
            ->assertSessionHas('status', 'Personne créée.');

        $person = Person::query()->sole();
        $this->assertSame('Martin', $person->last_name);
        $this->assertSame('Claire', $person->first_name);

        $this->get(route('settings.people.index'))->assertOk()->assertSeeInOrder(['Martin', 'Claire']);
    }

    public function test_a13_last_name_and_first_name_are_both_required(): void
    {
        $this->post(route('settings.people.store'), ['last_name' => '', 'first_name' => '  '])
            ->assertSessionHasErrors([
                'last_name' => 'Le champ nom est obligatoire.',
                'first_name' => 'Le champ prénom est obligatoire.',
            ]);

        $this->assertDatabaseCount('people', 0);
    }

    public function test_a13_last_name_and_first_name_are_limited_to_100_characters(): void
    {
        $this->post(route('settings.people.store'), ['last_name' => str_repeat('é', 101), 'first_name' => str_repeat('a', 101)])
            ->assertSessionHasErrors([
                'last_name' => 'Le champ nom ne doit pas dépasser 100 caractères.',
                'first_name' => 'Le champ prénom ne doit pas dépasser 100 caractères.',
            ]);

        $this->assertDatabaseCount('people', 0);

        $this->post(route('settings.people.store'), ['last_name' => str_repeat('é', 100), 'first_name' => ' '.str_repeat('a', 100).' '])
            ->assertSessionHasNoErrors();

        $this->assertSame(str_repeat('a', 100), Person::query()->sole()->first_name);
    }

    public function test_a13_names_must_be_printable_on_a_single_line(): void
    {
        $this->post(route('settings.people.store'), ['last_name' => "Mar\ntin", 'first_name' => "Cla\u{200B}ire"])
            ->assertSessionHasErrors([
                'last_name' => 'Le champ nom ne doit contenir que des caractères imprimables, sur une seule ligne.',
                'first_name' => 'Le champ prénom ne doit contenir que des caractères imprimables, sur une seule ligne.',
            ]);

        $this->assertDatabaseCount('people', 0);
    }

    public function test_a14_homonyms_may_coexist(): void
    {
        Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);

        $this->post(route('settings.people.store'), ['last_name' => 'Martin', 'first_name' => 'Claire'])
            ->assertSessionHasNoErrors();
        $this->post(route('settings.people.store'), ['last_name' => 'MARTIN', 'first_name' => 'claire'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('people', 3);
    }

    public function test_a15_last_name_and_first_name_are_modified(): void
    {
        $person = Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);

        $this->get(route('settings.people.edit', $person))
            ->assertOk()
            ->assertSee('value="Martin"', false)
            ->assertSee('value="Claire"', false);

        $this->put(route('settings.people.update', $person), ['last_name' => 'Durand', 'first_name' => 'Claire-Marie'])
            ->assertRedirect(route('settings.people.index'))
            ->assertSessionHas('status', 'Personne modifiée.');

        $person->refresh();
        $this->assertSame('Durand', $person->last_name);
        $this->assertSame('Claire-Marie', $person->first_name);
    }

    public function test_a16_an_unassigned_person_is_really_deleted_after_confirmation(): void
    {
        $person = Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);

        $this->get(route('settings.people.index'))
            ->assertSee('data-confirm="Confirmer la suppression de la personne « Martin Claire » ?"', false);

        $this->delete(route('settings.people.destroy', $person))
            ->assertRedirect(route('settings.people.index'))
            ->assertSessionHas('status', 'Personne supprimée.');

        $this->assertModelMissing($person);
    }

    public function test_people_are_sorted_by_last_name_then_first_name(): void
    {
        Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Paul']);
        Person::factory()->create(['last_name' => 'Durand', 'first_name' => 'Zoé']);
        Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);

        $this->get(route('settings.people.index'))
            ->assertSeeInOrder(['Durand', 'Zoé', 'Martin', 'Claire', 'Martin', 'Paul']);
    }

    public function test_a23_person_changes_are_journaled(): void
    {
        $this->post(route('settings.people.store'), ['last_name' => 'Martin', 'first_name' => 'Claire']);
        $person = Person::query()->sole();

        $this->put(route('settings.people.update', $person), ['last_name' => 'Martin', 'first_name' => 'Claire']);
        $this->put(route('settings.people.update', $person), ['last_name' => 'Durand', 'first_name' => 'Claire']);
        $this->delete(route('settings.people.destroy', $person));

        $entries = AuditLog::query()->orderBy('id')->get();
        $this->assertSame(
            [AuditEvent::PersonCreated, AuditEvent::PersonUpdated, AuditEvent::PersonDeleted],
            $entries->pluck('event')->all(),
        );
        $this->assertSame([$this->user->id, $this->user->id, $this->user->id], $entries->pluck('actor_id')->all());
        $this->assertSame([null, null, null], $entries->pluck('target_user_id')->all());
        $this->assertEquals(['id' => $person->id, 'label' => "Personne n° {$person->id}"], $entries[0]->metadata);
        $this->assertEquals(
            ['id' => $person->id, 'label' => "Personne n° {$person->id}", 'fields' => 'last_name'],
            $entries[1]->metadata,
        );
        $this->assertEquals(['id' => $person->id, 'label' => "Personne n° {$person->id}"], $entries[2]->metadata);
        // QA15 : aucun nom de personne dans le journal, ancien ou nouveau.
        $this->assertDoesNotMatchRegularExpression('/Martin|Durand|Claire/', $entries->pluck('metadata')->toJson());
    }

    public function test_a23_refused_person_attempts_are_not_journaled(): void
    {
        $person = Person::factory()->create();

        $this->post(route('settings.people.store'), ['last_name' => '', 'first_name' => 'Claire']);
        $this->put(route('settings.people.update', $person), ['last_name' => str_repeat('a', 101), 'first_name' => 'Claire']);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a26_person_events_have_french_labels(): void
    {
        $this->assertSame('Personne créée', AuditEvent::PersonCreated->label());
        $this->assertSame('Personne modifiée', AuditEvent::PersonUpdated->label());
        $this->assertSame('Personne supprimée', AuditEvent::PersonDeleted->label());
    }
}
