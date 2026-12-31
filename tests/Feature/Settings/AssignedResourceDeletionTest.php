<?php

namespace Tests\Feature\Settings;

use App\Enums\Role;
use App\Exceptions\SettingsResourceAssigned;
use App\Models\HrEntry;
use App\Models\Machine;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\Person;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Suppression d'une personne ou d'une machine affectée (spécification 002,
 * E14 septies, G3, LE5) : critères A-22 et E-7, et schéma des affectations
 * (clés étrangères RESTRICT et CASCADE, conception des lots D et E, § 1).
 */
class AssignedResourceDeletionTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->accountWithRole(Role::User));
    }

    /**
     * E-7, A-22 : une personne affectée, y compris à une opération d'un OF
     * terminé, n'est pas supprimée ; le message indique le nombre
     * d'opérations ; rien n'est journalisé.
     */
    public function test_e7_an_assigned_person_is_not_deleted(): void
    {
        Exceptions::fake();
        $person = Person::factory()->create();
        $completed = ManufacturingOrder::factory()->completed()->create();
        Operation::factory()->for($completed)->create()->people()->attach($person);

        $this->delete(route('settings.people.destroy', $person))
            ->assertRedirect(route('settings.people.index'))
            ->assertSessionHas('error', 'Cette personne est affectée à 1 opération : elle ne peut pas être supprimée.');

        Operation::factory()->count(2)->create()->each(fn (Operation $operation) => $operation->people()->attach($person));

        $this->delete(route('settings.people.destroy', $person))
            ->assertSessionHas('error', 'Cette personne est affectée à 3 opérations : elle ne peut pas être supprimée.');

        $this->assertModelExists($person);
        $this->assertDatabaseCount('operation_person', 3);
        $this->assertDatabaseCount('audit_logs', 0);
        Exceptions::assertNotReported(SettingsResourceAssigned::class);

        $this->followingRedirects()
            ->delete(route('settings.people.destroy', $person))
            ->assertOk()
            ->assertSee('Cette personne est affectée à 3 opérations : elle ne peut pas être supprimée.');
    }

    /**
     * E-7, A-22 : idem pour une machine, y compris d'un OF terminé.
     */
    public function test_e7_an_assigned_machine_is_not_deleted(): void
    {
        $machine = Machine::factory()->create();
        $completed = ManufacturingOrder::factory()->completed()->create();
        Operation::factory()->count(2)->for($completed)->create()
            ->each(fn (Operation $operation) => $operation->machines()->attach($machine));

        $this->delete(route('settings.machines.destroy', $machine))
            ->assertRedirect(route('settings.machines.index'))
            ->assertSessionHas('error', 'Cette machine est affectée à 2 opérations : elle ne peut pas être supprimée.');

        $this->assertModelExists($machine);
        $this->assertDatabaseCount('machine_operation', 2);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * E-7 : sans affectation (ou après retrait de toutes ses affectations),
     * la suppression réussit.
     */
    public function test_e7_an_unassigned_resource_is_deleted(): void
    {
        $person = Person::factory()->create();
        $machine = Machine::factory()->create();
        $operation = Operation::factory()->create();
        $operation->people()->attach($person);
        $operation->machines()->attach($machine);

        $this->putJson(route('planning.operations.update', $operation), [
            'start' => $operation->start_half_day, 'end' => $operation->end_half_day, 'version' => 1,
            'people' => [], 'machines' => [],
        ])->assertOk();

        $this->delete(route('settings.people.destroy', $person))->assertSessionHas('status', 'Personne supprimée.');
        $this->delete(route('settings.machines.destroy', $machine))->assertSessionHas('status', 'Machine supprimée.');

        $this->assertModelMissing($person);
        $this->assertModelMissing($machine);
    }

    /**
     * E-7 : en JSON, le refus répond 409 avec le message.
     */
    public function test_e7_refusal_in_json_answers_409(): void
    {
        $machine = Machine::factory()->create();
        Operation::factory()->create()->machines()->attach($machine);

        $this->deleteJson(route('settings.machines.destroy', $machine))
            ->assertConflict()
            ->assertExactJson(['message' => 'Cette machine est affectée à 1 opération : elle ne peut pas être supprimée.', 'code' => 'assigned']);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function resources(): array
    {
        return ['personne' => ['person'], 'machine' => ['machine']];
    }

    /**
     * LE5 (filet) : une affectation apparue après le contrôle applicatif
     * est refusée par la clé étrangère (RESTRICT), traduite en même refus ;
     * rien n'est supprimé.
     */
    #[DataProvider('resources')]
    public function test_e7_foreign_key_refusal_is_translated(string $kind): void
    {
        $operation = Operation::factory()->create();
        [$model, $table, $column, $route, $message] = $kind === 'person'
            ? [Person::factory()->create(), 'operation_person', 'person_id', 'settings.people.destroy', 'Cette personne est affectée à 1 opération : elle ne peut pas être supprimée.']
            : [Machine::factory()->create(), 'machine_operation', 'machine_id', 'settings.machines.destroy', 'Cette machine est affectée à 1 opération : elle ne peut pas être supprimée.'];

        // Affectation insérée juste avant l'ordre DELETE, après le contrôle.
        $model::deleting(fn () => DB::table($table)->insert(['operation_id' => $operation->id, $column => $model->id]));

        $this->delete(route($route, $model))->assertSessionHas('error', $message);

        $this->assertModelExists($model);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * Schéma (§ 1) : la base refuse elle-même la suppression d'une
     * ressource affectée (RESTRICT) et un doublon d'affectation (clé
     * primaire composite).
     */
    public function test_schema_restricts_assigned_resources_and_duplicates(): void
    {
        $operation = Operation::factory()->create();
        $person = Person::factory()->create();
        $machine = Machine::factory()->create();
        $operation->people()->attach($person);
        $operation->machines()->attach($machine);

        $this->assertThrows(fn () => DB::table('people')->where('id', $person->id)->delete(), QueryException::class);
        $this->assertThrows(fn () => DB::table('machines')->where('id', $machine->id)->delete(), QueryException::class);
        $this->assertThrows(
            fn () => DB::table('operation_person')->insert(['operation_id' => $operation->id, 'person_id' => $person->id]),
            QueryException::class,
        );
        $this->assertThrows(
            fn () => DB::table('machine_operation')->insert(['operation_id' => $operation->id, 'machine_id' => 999999]),
            QueryException::class,
        );
    }

    /**
     * HR-9 (LK7) : une personne qui a une entrée RH n'est pas supprimée.
     */
    public function test_hr9_a_person_with_an_hr_entry_is_not_deleted(): void
    {
        $person = Person::factory()->create();
        HrEntry::factory()->for($person)->create();

        $this->delete(route('settings.people.destroy', $person))
            ->assertSessionHas('error', 'Cette personne a 1 entrée RH : elle ne peut pas être supprimée.');

        Operation::factory()->count(2)->create()->each(fn (Operation $operation) => $operation->people()->attach($person));

        $this->delete(route('settings.people.destroy', $person))
            ->assertSessionHas('error', 'Cette personne est affectée à 2 opérations et a 1 entrée RH : elle ne peut pas être supprimée.');
        $this->assertModelExists($person);

        $this->expectException(QueryException::class);
        DB::table('people')->where('id', $person->id)->delete();
    }
}
