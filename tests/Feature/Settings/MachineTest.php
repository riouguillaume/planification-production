<?php

namespace Tests\Feature\Settings;

use App\Actions\Settings\CreateMachine;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\Machine;
use App\Models\User;
use App\Rules\UniqueMachineName;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Machines (spécification 002, lot A) : critères A-17 à A-20, et A-23 et
 * A-26 pour les machines. A-22 (refus pour une machine affectée) est
 * couvert au lot E par AssignedResourceDeletionTest.
 */
class MachineTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->accountWithRole(Role::User);
        $this->actingAs($this->user);
    }

    // ------------------------------------------------------------------
    // Création (A-17)
    // ------------------------------------------------------------------

    public function test_a17_machine_is_created_with_a_name_and_an_optional_description(): void
    {
        $this->post(route('settings.machines.store'), ['name' => ' Presse plieuse ', 'description' => ' Amada 100 t '])
            ->assertRedirect(route('settings.machines.index'))
            ->assertSessionHas('status', 'Machine créée.');
        $this->post(route('settings.machines.store'), ['name' => 'Scie', 'description' => ''])
            ->assertSessionHasNoErrors();
        $this->post(route('settings.machines.store'), ['name' => 'Tour'])
            ->assertSessionHasNoErrors();

        $this->assertSame('Amada 100 t', Machine::query()->where('name', 'Presse plieuse')->value('description'));
        $this->assertNull(Machine::query()->where('name', 'Scie')->value('description'));
        $this->assertNull(Machine::query()->where('name', 'Tour')->value('description'));

        $this->get(route('settings.machines.index'))->assertOk()->assertSeeInOrder(['Presse plieuse', 'Amada 100 t', 'Scie', 'Tour']);
    }

    public function test_a17_name_is_required_and_limited_to_100_characters(): void
    {
        $this->post(route('settings.machines.store'), ['name' => ''])
            ->assertSessionHasErrors(['name' => 'Le champ nom est obligatoire.']);
        $this->post(route('settings.machines.store'), ['name' => str_repeat('é', 101)])
            ->assertSessionHasErrors(['name' => 'Le champ nom ne doit pas dépasser 100 caractères.']);

        $this->assertDatabaseCount('machines', 0);

        $this->post(route('settings.machines.store'), ['name' => str_repeat('é', 100)])->assertSessionHasNoErrors();
    }

    public function test_a17_description_is_limited_to_255_characters_on_a_single_line(): void
    {
        $this->post(route('settings.machines.store'), ['name' => 'Tour', 'description' => str_repeat('é', 256)])
            ->assertSessionHasErrors(['description' => 'Le champ descriptif ne doit pas dépasser 255 caractères.']);
        $this->post(route('settings.machines.store'), ['name' => 'Tour', 'description' => "Ligne 1\nLigne 2"])
            ->assertSessionHasErrors(['description' => 'Le champ descriptif ne doit contenir que des caractères imprimables, sur une seule ligne.']);
        $this->post(route('settings.machines.store'), ['name' => "To\tur"])
            ->assertSessionHasErrors(['name' => 'Le champ nom ne doit contenir que des caractères imprimables, sur une seule ligne.']);

        $this->assertDatabaseCount('machines', 0);

        $this->post(route('settings.machines.store'), ['name' => 'Tour', 'description' => str_repeat('é', 255)])
            ->assertSessionHasNoErrors();
    }

    // ------------------------------------------------------------------
    // Unicité du nom (A-18)
    // ------------------------------------------------------------------

    /**
     * @return array<string, array{string}>
     */
    public static function duplicateNames(): array
    {
        return [
            'casse' => ['presse plieuse'],
            'espaces de début et de fin' => ['  Presse plieuse  '],
            'casse et espaces' => [' PRESSE PLIEUSE '],
            'accent ajouté' => ['Préssé plieuse'],
            'accent et casse' => ['PRÉSSE PLIEUSE'],
        ];
    }

    #[DataProvider('duplicateNames')]
    public function test_a18_creation_refuses_the_name_of_another_machine(string $name): void
    {
        Machine::factory()->create(['name' => 'Presse plieuse']);

        $this->post(route('settings.machines.store'), ['name' => $name])
            ->assertSessionHasErrors(['name' => UniqueMachineName::MESSAGE]);

        $this->assertDatabaseCount('machines', 1);
    }

    public function test_a18_accented_variants_are_duplicates_at_creation_and_modification(): void
    {
        Machine::factory()->create(['name' => 'Perceuse à colonne']);
        $machine = Machine::factory()->create(['name' => 'Tour']);

        $this->post(route('settings.machines.store'), ['name' => 'Perceuse a colonne'])
            ->assertSessionHasErrors(['name' => UniqueMachineName::MESSAGE]);
        $this->put(route('settings.machines.update', $machine), ['name' => ' PERCEUSE A COLONNE'])
            ->assertSessionHasErrors(['name' => UniqueMachineName::MESSAGE]);

        $this->assertSame('Tour', $machine->fresh()->name);
    }

    public function test_a18_a_machine_keeps_its_own_name_or_changes_its_case(): void
    {
        $machine = Machine::factory()->create(['name' => 'Tour']);

        $this->put(route('settings.machines.update', $machine), ['name' => 'TOUR', 'description' => 'CN'])
            ->assertSessionHasNoErrors();

        $this->assertSame('TOUR', $machine->fresh()->name);
    }

    public function test_a18_unique_index_refusal_becomes_a_validation_message(): void
    {
        Machine::factory()->create(['name' => 'Perceuse à colonne']);

        try {
            app(CreateMachine::class)(['name' => 'perceuse a colonne ', 'description' => null], $this->user);
            $this->fail('Doublon accepté.');
        } catch (ValidationException $exception) {
            $this->assertSame([UniqueMachineName::MESSAGE], $exception->errors()['name']);
        }

        $this->assertDatabaseCount('machines', 1);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a18_database_index_ignores_case_accents_and_trailing_spaces(): void
    {
        DB::table('machines')->insert(['name' => 'Perceuse à colonne']);

        foreach (['perceuse a colonne', 'PERCEUSE À COLONNE', 'Perceuse à colonne  '] as $name) {
            try {
                DB::table('machines')->insert(['name' => $name]);
                $this->fail("Doublon accepté par la base : {$name}");
            } catch (UniqueConstraintViolationException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    // ------------------------------------------------------------------
    // Modification et suppression (A-19, A-20)
    // ------------------------------------------------------------------

    public function test_a19_name_and_description_are_modified(): void
    {
        $machine = Machine::factory()->create(['name' => 'Tour', 'description' => 'Ancien']);

        $this->get(route('settings.machines.edit', $machine))
            ->assertOk()
            ->assertSee('value="Tour"', false)
            ->assertSee('value="Ancien"', false);

        $this->put(route('settings.machines.update', $machine), ['name' => 'Tour CN', 'description' => 'Mazak'])
            ->assertRedirect(route('settings.machines.index'))
            ->assertSessionHas('status', 'Machine modifiée.');

        $machine->refresh();
        $this->assertSame('Tour CN', $machine->name);
        $this->assertSame('Mazak', $machine->description);

        $this->put(route('settings.machines.update', $machine), ['name' => 'Tour CN', 'description' => ''])
            ->assertSessionHasNoErrors();
        $this->assertNull($machine->fresh()->description);
    }

    public function test_a20_an_unassigned_machine_is_really_deleted_after_confirmation(): void
    {
        $machine = Machine::factory()->create(['name' => 'Tour']);

        $this->get(route('settings.machines.index'))
            ->assertSee('data-confirm="Confirmer la suppression de la machine « Tour » ?"', false);

        $this->delete(route('settings.machines.destroy', $machine))
            ->assertRedirect(route('settings.machines.index'))
            ->assertSessionHas('status', 'Machine supprimée.');

        $this->assertModelMissing($machine);

        $this->post(route('settings.machines.store'), ['name' => 'tour'])->assertSessionHasNoErrors();
    }

    public function test_machines_are_sorted_by_name(): void
    {
        Machine::factory()->create(['name' => 'Tour']);
        Machine::factory()->create(['name' => 'Équerreuse']);
        Machine::factory()->create(['name' => 'Fraiseuse']);

        $this->get(route('settings.machines.index'))->assertSeeInOrder(['Équerreuse', 'Fraiseuse', 'Tour']);
    }

    // ------------------------------------------------------------------
    // Journal (A-23) et langue (A-26)
    // ------------------------------------------------------------------

    public function test_a23_machine_changes_are_journaled(): void
    {
        $this->post(route('settings.machines.store'), ['name' => 'Tour', 'description' => '']);
        $machine = Machine::query()->sole();

        $this->put(route('settings.machines.update', $machine), ['name' => 'Tour', 'description' => '']);
        $this->put(route('settings.machines.update', $machine), ['name' => 'Tour', 'description' => 'Mazak']);
        $this->delete(route('settings.machines.destroy', $machine));

        $entries = AuditLog::query()->orderBy('id')->get();
        $this->assertSame(
            [AuditEvent::MachineCreated, AuditEvent::MachineUpdated, AuditEvent::MachineDeleted],
            $entries->pluck('event')->all(),
        );
        $this->assertSame([$this->user->id, $this->user->id, $this->user->id], $entries->pluck('actor_id')->all());
        $this->assertEquals(['id' => $machine->id, 'label' => 'Tour'], $entries[0]->metadata);
        $this->assertEquals(
            ['id' => $machine->id, 'label' => 'Tour', 'description.old' => null, 'description.new' => 'Mazak'],
            $entries[1]->metadata,
        );
        $this->assertEquals(['id' => $machine->id, 'label' => 'Tour'], $entries[2]->metadata);
    }

    public function test_a23_refused_machine_attempts_are_not_journaled(): void
    {
        Machine::factory()->create(['name' => 'Tour']);

        $this->post(route('settings.machines.store'), ['name' => 'tour']);
        $this->post(route('settings.machines.store'), ['name' => 'Scie', 'description' => str_repeat('a', 256)]);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_a26_machine_events_have_french_labels(): void
    {
        $this->assertSame('Machine créée', AuditEvent::MachineCreated->label());
        $this->assertSame('Machine modifiée', AuditEvent::MachineUpdated->label());
        $this->assertSame('Machine supprimée', AuditEvent::MachineDeleted->label());
    }
}
