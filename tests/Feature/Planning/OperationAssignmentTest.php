<?php

namespace Tests\Feature\Planning;

use App\Actions\Planning\UpdateOperation;
use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Http\Requests\Planning\UpdateOperationRequest;
use App\Models\AuditLog;
use App\Models\Machine;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\Person;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Affectation de personnes et de machines aux opérations (spécification
 * 002, lot E : LE1, LE2, LE6, LE7, LE8 ; conception des lots D et E, §§ 2
 * et 3) : E-1, E-2, E-3, E-8, E-9 et les trois rôles (G1).
 */
class OperationAssignmentTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /**
     * Lundi 4 janvier 2027, matin.
     */
    private const MONDAY = 19726;

    private User $user;

    private Operation $operation;

    private Person $durand;

    private Person $martin;

    private Machine $press;

    private Machine $lathe;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 10:00:00', 'Europe/Paris'));
        $this->user = $this->accountWithRole(Role::User);
        $this->actingAs($this->user);

        $order = ManufacturingOrder::factory()->create(['number' => 'OF-12']);
        $type = OperationType::factory()->create(['name' => 'Usinage']);
        $this->operation = Operation::factory()->for($order)->for($type)->between(self::MONDAY, self::MONDAY + 2)->create();
        $this->martin = Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);
        $this->durand = Person::factory()->create(['last_name' => 'Durand', 'first_name' => 'Zoé']);
        $this->press = Machine::factory()->create(['name' => 'Presse']);
        $this->lathe = Machine::factory()->create(['name' => 'Tour']);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function save(array $body, int $version = 1): TestResponse
    {
        return $this->putJson(route('planning.operations.update', $this->operation), [
            'start' => self::MONDAY, 'end' => self::MONDAY + 2, 'version' => $version, ...$body,
        ]);
    }

    /**
     * E-1 : plusieurs personnes et machines affectées en un enregistrement,
     * renvoyées triées, retrouvées à la relecture de la fenêtre ; retirées
     * en les décochant ; une liste vide retire tout.
     */
    public function test_e1_assigns_and_unassigns_people_and_machines(): void
    {
        $this->save(['people' => [$this->martin->id, $this->durand->id], 'machines' => [$this->lathe->id, $this->press->id]])
            ->assertOk()
            ->assertJsonPath('operation.people', collect([$this->martin->id, $this->durand->id])->sort()->values()->all())
            ->assertJsonPath('operation.machines', collect([$this->lathe->id, $this->press->id])->sort()->values()->all())
            ->assertJsonPath('operation.version', 2);

        $window = $this->getJson(route('planning.window'))->assertOk();
        $this->assertEqualsCanonicalizing([$this->martin->id, $this->durand->id], $window->json('operations.0.people'));
        $this->assertEqualsCanonicalizing([$this->lathe->id, $this->press->id], $window->json('operations.0.machines'));

        $this->save(['people' => [$this->durand->id], 'machines' => [$this->press->id]], 2)
            ->assertOk()
            ->assertJsonPath('operation.people', [$this->durand->id])
            ->assertJsonPath('operation.machines', [$this->press->id])
            ->assertJsonPath('operation.version', 3);

        $this->save(['people' => [], 'machines' => []], 3)
            ->assertOk()
            ->assertJsonPath('operation.people', [])
            ->assertJsonPath('operation.machines', [])
            ->assertJsonPath('operation.version', 4);

        $this->assertDatabaseCount('operation_person', 0);
        $this->assertDatabaseCount('machine_operation', 0);
    }

    /**
     * Listes absentes : affectations inchangées (étirement, déplacement du
     * lot D) ; une seule liste envoyée ne touche pas l'autre.
     */
    public function test_absent_lists_leave_assignments_unchanged(): void
    {
        $this->operation->people()->attach($this->martin);
        $this->operation->machines()->attach($this->press);

        $this->putJson(route('planning.operations.update', $this->operation), [
            'start' => self::MONDAY + 1, 'end' => self::MONDAY + 4, 'version' => 1,
        ])->assertOk()
            ->assertJsonPath('operation.people', [$this->martin->id])
            ->assertJsonPath('operation.machines', [$this->press->id]);

        $this->save(['start' => self::MONDAY + 1, 'end' => self::MONDAY + 4, 'people' => []], 2)
            ->assertOk()
            ->assertJsonPath('operation.people', [])
            ->assertJsonPath('operation.machines', [$this->press->id]);
    }

    /**
     * LE2 : la version change si la période ou les affectations changent ;
     * un enregistrement identique ne la change pas.
     */
    public function test_version_changes_only_when_period_or_assignments_change(): void
    {
        $this->operation->people()->attach($this->martin);

        $this->save(['people' => [$this->martin->id], 'machines' => []])
            ->assertOk()
            ->assertJsonPath('operation.version', 1);

        $this->save(['machines' => [$this->press->id]])
            ->assertOk()
            ->assertJsonPath('operation.version', 2);

        $this->assertSame(2, $this->operation->fresh()->version);
    }

    /**
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function invalidAssignments(): array
    {
        return [
            'personnes non liste' => [['people' => 'abc'], 'people', 'Le champ personnes doit être une liste.'],
            'personnes nulles' => [['people' => null], 'people', 'Le champ personnes doit être une liste.'],
            'personnes en objet' => [['people' => ['a' => 1]], 'people', 'Le champ personnes doit être une liste.'],
            'personne non entière' => [['people' => ['x']], 'people', UpdateOperationRequest::INVALID_PEOPLE_MESSAGE],
            'personne négative' => [['people' => [-1]], 'people', UpdateOperationRequest::INVALID_PEOPLE_MESSAGE],
            'personne booléenne' => [['people' => [true]], 'people', UpdateOperationRequest::INVALID_PEOPLE_MESSAGE],
            'personne inexistante' => [['people' => [999999]], 'people', UpdateOperationRequest::MISSING_PEOPLE_MESSAGE],
            'machines non liste' => [['machines' => 5], 'machines', 'Le champ machines doit être une liste.'],
            'machine non entière' => [['machines' => [[1]]], 'machines', UpdateOperationRequest::INVALID_MACHINES_MESSAGE],
            'machine inexistante' => [['machines' => [999999]], 'machines', UpdateOperationRequest::MISSING_MACHINES_MESSAGE],
            'trop de personnes' => [['people' => range(1, 201)], 'people', 'Le champ personnes ne doit pas contenir plus de 200 éléments.'],
        ];
    }

    /**
     * E-2 : une liste invalide ou une ressource inexistante est refusée
     * (422, message français sur la clé de la liste) ; rien n'est
     * enregistré, ni la période ni l'autre liste.
     *
     * @param  array<string, mixed>  $body
     */
    #[DataProvider('invalidAssignments')]
    public function test_e2_invalid_or_unknown_resources_are_refused(array $body, string $field, string $message): void
    {
        $this->save(['end' => self::MONDAY + 6, 'people' => [$this->martin->id], 'machines' => [$this->press->id], ...$body])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([$field => $message]);

        $this->assertSame(self::MONDAY + 2, $this->operation->fresh()->end_half_day);
        $this->assertSame(1, $this->operation->fresh()->version);
        $this->assertDatabaseCount('operation_person', 0);
        $this->assertDatabaseCount('machine_operation', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * E-2 : une liste mêlant ressources existantes et inexistante est
     * refusée en entier ; un doublon aussi.
     */
    public function test_e2_partially_unknown_or_duplicated_lists_are_refused(): void
    {
        $this->save(['people' => [$this->martin->id, 999999]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['people' => UpdateOperationRequest::MISSING_PEOPLE_MESSAGE]);
        $this->save(['machines' => [$this->press->id, $this->press->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['machines' => UpdateOperationRequest::DUPLICATE_MACHINES_MESSAGE]);
        $this->save(['people' => [$this->martin->id, (string) $this->martin->id]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['people' => UpdateOperationRequest::DUPLICATE_PEOPLE_MESSAGE]);

        $this->assertDatabaseCount('operation_person', 0);
        $this->assertDatabaseCount('machine_operation', 0);
    }

    /**
     * E-2, LE5 : une ressource supprimée entre la validation et l'écriture
     * est refusée par l'action, sous verrou ; rien n'est enregistré.
     */
    public function test_e2_resource_deleted_after_validation_is_refused_by_the_action(): void
    {
        $gone = Machine::factory()->create();
        $goneId = $gone->id;
        $gone->delete();

        $this->assertThrows(
            fn () => app(UpdateOperation::class)($this->operation, self::MONDAY, self::MONDAY + 4, 1, $this->user, [$this->martin->id], [$goneId]),
            ValidationException::class,
            UpdateOperationRequest::MISSING_MACHINES_MESSAGE,
        );

        $this->assertSame(1, $this->operation->fresh()->version);
        $this->assertDatabaseCount('operation_person', 0);
    }

    /**
     * E-3, LE2 : des affectations enregistrées sur une version dépassée sont
     * refusées (409 « stale ») avec l'opération actuelle et ses
     * affectations ; rien n'est modifié.
     */
    public function test_e3_stale_assignment_is_refused_with_the_current_operation(): void
    {
        $this->save(['people' => [$this->martin->id]])->assertOk();

        $this->save(['people' => [$this->durand->id], 'machines' => [$this->press->id]], 1)
            ->assertConflict()
            ->assertExactJson([
                'message' => 'Cette opération a été modifiée par un autre utilisateur.',
                'code' => 'stale',
                'operation' => [
                    'id' => $this->operation->id,
                    'manufacturing_order_id' => $this->operation->manufacturing_order_id,
                    'operation_type_id' => $this->operation->operation_type_id,
                    'start' => self::MONDAY,
                    'end' => self::MONDAY + 2,
                    'comment' => null,
                    'version' => 2,
                    'people' => [$this->martin->id],
                    'machines' => [],
                ],
            ]);

        $this->assertSame([$this->martin->id], $this->operation->people()->pluck('people.id')->all());
        $this->assertDatabaseCount('machine_operation', 0);
    }

    /**
     * E-8, LE6 : un changement d'affectations produit une entrée
     * « Opération modifiée » qui le signale et nomme les machines ajoutées
     * et retirées, jamais les personnes, avec la période inchangée ; un
     * enregistrement sans changement n'en produit pas.
     */
    public function test_e8_assignment_changes_are_journaled(): void
    {
        $this->operation->people()->attach($this->martin);
        $this->operation->machines()->attach($this->press);

        $this->save(['people' => [$this->martin->id], 'machines' => [$this->press->id]])->assertOk();
        $this->assertDatabaseCount('audit_logs', 0);

        $this->save(['people' => [$this->durand->id], 'machines' => [$this->lathe->id, $this->press->id]])->assertOk();
        $this->save(['end' => self::MONDAY + 3, 'people' => [$this->durand->id, $this->martin->id], 'machines' => []], 2)->assertOk();

        $entries = AuditLog::query()->orderBy('id')->get();
        $this->assertSame([AuditEvent::OperationUpdated, AuditEvent::OperationUpdated], $entries->pluck('event')->all());
        $this->assertEquals([
            'id' => $this->operation->id, 'manufacturing_order_number' => 'OF-12', 'operation_type' => 'Usinage',
            'period' => 'du lun. 4 janv. 2027 matin au lun. 4 janv. 2027 après-midi',
            'assignments' => 'changed',
            'machines_added' => 'Tour',
        ], $entries[0]->metadata);
        $this->assertEquals([
            'id' => $this->operation->id, 'manufacturing_order_number' => 'OF-12', 'operation_type' => 'Usinage',
            'old_period' => 'du lun. 4 janv. 2027 matin au lun. 4 janv. 2027 après-midi',
            'new_period' => 'du lun. 4 janv. 2027 matin au mar. 5 janv. 2027 matin',
            'assignments' => 'changed',
            'machines_removed' => 'Presse, Tour',
        ], $entries[1]->metadata);
    }

    /**
     * E-8, LE6 : quand seules des personnes changent, l'entrée dit que les
     * affectations ont changé, sans nom ni identifiant de personne.
     */
    public function test_e8_people_changes_are_journaled_without_naming_anyone(): void
    {
        $this->operation->people()->attach($this->martin);
        $this->save(['people' => [$this->durand->id]])->assertOk();

        $entry = AuditLog::query()->sole();
        $this->assertEquals([
            'id' => $this->operation->id, 'manufacturing_order_number' => 'OF-12', 'operation_type' => 'Usinage',
            'period' => 'du lun. 4 janv. 2027 matin au lun. 4 janv. 2027 après-midi',
            'assignments' => 'changed',
        ], $entry->metadata);
        $this->assertDoesNotMatchRegularExpression('/Martin|Claire|Durand|Zoé/u', json_encode($entry->metadata, JSON_UNESCAPED_UNICODE));
    }

    /**
     * LE6 : un simple changement de période ne parle pas d'affectations.
     */
    public function test_e8_period_change_alone_does_not_mention_assignments(): void
    {
        $this->operation->people()->attach($this->martin);
        $this->save(['end' => self::MONDAY + 3, 'people' => [$this->martin->id]])->assertOk();

        $this->assertArrayNotHasKey('assignments', AuditLog::query()->sole()->metadata);
    }

    /**
     * E-8 : la page Journal présente le changement d'affectations en français,
     * sans nom de personne.
     */
    public function test_e8_journal_page_shows_assignment_changes_in_french(): void
    {
        $this->operation->machines()->attach($this->press);
        $this->save(['people' => [$this->martin->id, $this->durand->id], 'machines' => []])->assertOk();

        $this->actingAsConfirmed($this->accountWithRole(Role::Admin))
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee('Opération modifiée')
            ->assertSee('Affectations : modifiées')
            ->assertDontSee('Durand Zoé')
            ->assertDontSee('Martin Claire')
            ->assertSee('Machines retirées : Presse')
            ->assertDontSee('assignments')
            ->assertDontSee('machines_removed');
    }

    /**
     * E-9, LE7 : supprimer une opération retire ses affectations ; les
     * personnes et machines restent, avec les affectations des autres
     * opérations.
     */
    public function test_e9_deleting_an_operation_removes_its_assignments_only(): void
    {
        $other = Operation::factory()->create();
        $this->operation->people()->attach([$this->martin->id, $this->durand->id]);
        $this->operation->machines()->attach([$this->press->id]);
        $other->people()->attach([$this->martin->id]);
        $other->machines()->attach([$this->press->id]);

        $this->deleteJson(route('planning.operations.destroy', $this->operation), ['version' => 1])->assertOk();

        $this->assertSame(2, Person::query()->count());
        $this->assertSame(2, Machine::query()->count());
        $this->assertSame([$other->id], Operation::query()->pluck('id')->all());
        $this->assertSame(1, $other->people()->count());
        $this->assertSame(1, $other->machines()->count());
        $this->assertDatabaseCount('operation_person', 1);
        $this->assertDatabaseCount('machine_operation', 1);
    }

    /**
     * E-9, LE7 : supprimer un OF retire les affectations de ses opérations ;
     * les personnes et machines restent.
     */
    public function test_e9_deleting_an_order_removes_its_operations_assignments(): void
    {
        $order = $this->operation->manufacturingOrder;
        $second = Operation::factory()->for($order)->create();
        $this->operation->people()->attach([$this->martin->id]);
        $second->machines()->attach([$this->press->id, $this->lathe->id]);

        $this->deleteJson(route('planning.orders.destroy', $order), ['version' => 1])->assertOk();

        $this->assertDatabaseCount('operations', 0);
        $this->assertDatabaseCount('operation_person', 0);
        $this->assertDatabaseCount('machine_operation', 0);
        $this->assertSame(2, Person::query()->count());
        $this->assertSame(2, Machine::query()->count());
    }

    /**
     * LE8 : un renommage se voit à la lecture suivante de la fenêtre.
     */
    public function test_le8_renamed_resources_are_read_with_their_current_names(): void
    {
        $this->operation->people()->attach($this->martin);
        $this->martin->update(['last_name' => 'Bernard']);
        $this->press->update(['name' => 'Presse 2', 'description' => 'Hydraulique']);

        $this->getJson(route('planning.window'))
            ->assertOk()
            ->assertJsonFragment(['id' => $this->martin->id, 'last_name' => 'Bernard', 'first_name' => 'Claire'])
            ->assertJsonFragment(['id' => $this->press->id, 'name' => 'Presse 2', 'description' => 'Hydraulique']);
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function roles(): array
    {
        return [
            'super administrateur' => [Role::SuperAdmin],
            'administrateur' => [Role::Admin],
            'utilisateur' => [Role::User],
        ];
    }

    /**
     * G1 : les trois rôles affectent et lisent les ressources.
     */
    #[DataProvider('roles')]
    public function test_every_role_can_assign_resources(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));

        $this->save(['people' => [$this->martin->id], 'machines' => [$this->press->id]])
            ->assertOk()
            ->assertJsonPath('operation.people', [$this->martin->id]);

        $this->getJson(route('planning.window'))
            ->assertOk()
            ->assertJsonCount(2, 'people')
            ->assertJsonCount(2, 'machines')
            ->assertJsonPath('operations.0.machines', [$this->press->id]);
    }
}
