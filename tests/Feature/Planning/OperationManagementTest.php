<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use App\Http\Requests\Planning\StoreOperationRequest;
use App\Http\Requests\Planning\UpdateOperationRequest;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Édition des opérations côté serveur (spécification 002, lot D ;
 * conception des lots D et E, § 3) : D-2, D-3, D-4, D-5, D-7, D-8 et D-17
 * (trois rôles).
 */
class OperationManagementTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /**
     * Lundi 4 janvier 2027, matin.
     */
    private const MONDAY = 19726;

    /**
     * Samedi 9 janvier 2027, matin.
     */
    private const SATURDAY = self::MONDAY + 10;

    private ManufacturingOrder $order;

    private OperationType $type;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2027-01-04 10:00:00', 'Europe/Paris'));
        $this->actingAs($this->accountWithRole(Role::User));
        $this->order = ManufacturingOrder::factory()->create(['number' => 'OF-12']);
        $this->type = OperationType::factory()->create(['name' => 'Usinage']);
    }

    /**
     * D-2 : la création donne une opération d'une demi-journée, à la
     * demi-journée demandée, renvoyée selon le contrat et lue par la fenêtre.
     */
    public function test_d2_creates_a_one_half_day_operation(): void
    {
        $response = $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $this->order->id,
            'operation_type_id' => $this->type->id,
            'start' => self::MONDAY + 3,
        ])->assertCreated();

        $operation = Operation::query()->sole();
        $response->assertExactJson(['operation' => [
            'id' => $operation->id,
            'manufacturing_order_id' => $this->order->id,
            'operation_type_id' => $this->type->id,
            'start' => self::MONDAY + 3,
            'end' => self::MONDAY + 4,
            'comment' => null,
            'version' => 1,
            'people' => [],
            'machines' => [],
        ]]);

        $this->getJson(route('planning.window'))
            ->assertOk()
            ->assertJsonPath('operations.0.id', $operation->id)
            ->assertJsonPath('operations.0.end', self::MONDAY + 4);
    }

    /**
     * D-2, E5, LD2 : création un samedi après-midi et sur un OF terminé.
     */
    public function test_d2_creates_on_a_weekend_and_on_a_completed_order(): void
    {
        $completed = ManufacturingOrder::factory()->completed()->create();

        $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $completed->id,
            'operation_type_id' => $this->type->id,
            'start' => self::SATURDAY + 1,
        ])->assertCreated()->assertJsonPath('operation.start', self::SATURDAY + 1);

        $this->assertSame(1, $completed->operations()->count());
    }

    /**
     * D-3, critère 11 de la section 6 : type archivé ou inexistant : 422 ;
     * rien n'est créé.
     */
    public function test_d3_archived_or_unknown_type_is_refused(): void
    {
        $archived = OperationType::factory()->archived()->create();

        foreach ([$archived->id, 999999] as $typeId) {
            $this->postJson(route('planning.operations.store'), [
                'manufacturing_order_id' => $this->order->id,
                'operation_type_id' => $typeId,
                'start' => self::MONDAY,
            ])
                ->assertUnprocessable()
                ->assertJsonPath('errors.operation_type_id.0', StoreOperationRequest::UNAVAILABLE_TYPE_MESSAGE);
        }

        $this->assertDatabaseCount('operations', 0);
    }

    /**
     * D-3, C-27 : création sur un OF inexistant ou supprimé : 404 « Cet OF
     * n'existe plus. » ; rien n'est créé.
     */
    public function test_d3_missing_order_is_refused_with_404(): void
    {
        $deleted = ManufacturingOrder::factory()->create();
        $deleted->delete();

        foreach ([$deleted->id, 999999] as $orderId) {
            $this->postJson(route('planning.operations.store'), [
                'manufacturing_order_id' => $orderId,
                'operation_type_id' => $this->type->id,
                'start' => self::MONDAY,
            ])
                ->assertNotFound()
                ->assertExactJson(['message' => "Cet OF n'existe plus.", 'code' => 'missing']);
        }

        $this->assertDatabaseCount('operations', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidCreations(): array
    {
        return [
            'OF absent' => [['manufacturing_order_id' => null], 'manufacturing_order_id'],
            'OF non entier' => [['manufacturing_order_id' => 'abc'], 'manufacturing_order_id'],
            'type absent' => [['operation_type_id' => null], 'operation_type_id'],
            'type non entier' => [['operation_type_id' => '1.5'], 'operation_type_id'],
            'début absent' => [['start' => null], 'start'],
            'début décimal' => [['start' => 3.5], 'start'],
            'début trop loin' => [['start' => 1_000_000], 'start'],
            'début trop tôt' => [['start' => -1_000_001], 'start'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidCreations')]
    public function test_invalid_creation_is_refused_with_422(array $override, string $field): void
    {
        $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $this->order->id,
            'operation_type_id' => $this->type->id,
            'start' => self::MONDAY,
            ...$override,
        ])->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertDatabaseCount('operations', 0);
    }

    /**
     * D-4, E4, E5 : étirer un bord, samedi et dimanche compris, jusqu'à une
     * demi-journée au minimum ; chaque changement incrémente la version.
     */
    public function test_d4_stretches_either_edge_including_weekends(): void
    {
        $operation = Operation::factory()->for($this->order)->for($this->type)->between(self::MONDAY + 8, self::MONDAY + 10)->create();

        // Bord droit jusqu'au dimanche soir.
        $this->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY + 8, 'end' => self::SATURDAY + 4, 'version' => 1])
            ->assertOk()
            ->assertJsonPath('operation.end', self::SATURDAY + 4)
            ->assertJsonPath('operation.version', 2);

        // Bord gauche ramené au dimanche après-midi : une demi-journée.
        $this->putJson(route('planning.operations.update', $operation), ['start' => self::SATURDAY + 3, 'end' => self::SATURDAY + 4, 'version' => 2])
            ->assertOk()
            ->assertJsonPath('operation.start', self::SATURDAY + 3)
            ->assertJsonPath('operation.version', 3);

        $fresh = $operation->fresh();
        $this->assertSame([self::SATURDAY + 3, self::SATURDAY + 4, 3], [$fresh->start_half_day, $fresh->end_half_day, $fresh->version]);
    }

    /**
     * D-4, D-7, G7 : fin antérieure ou égale au début, durée de plus de 730
     * demi-journées : 422 avec un message en français ; 730 est accepté.
     */
    public function test_d4_d7_end_before_start_and_too_long_are_refused(): void
    {
        $operation = Operation::factory()->for($this->order)->between(self::MONDAY, self::MONDAY + 2)->create();
        $update = fn (int $start, int $end, int $version = 1) => $this->putJson(
            route('planning.operations.update', $operation),
            ['start' => $start, 'end' => $end, 'version' => $version],
        );

        $update(self::MONDAY + 4, self::MONDAY + 4)->assertUnprocessable()
            ->assertJsonPath('errors.end.0', UpdateOperationRequest::END_BEFORE_START_MESSAGE);
        $update(self::MONDAY + 4, self::MONDAY + 1)->assertUnprocessable()
            ->assertJsonPath('errors.end.0', UpdateOperationRequest::END_BEFORE_START_MESSAGE);
        $update(self::MONDAY, self::MONDAY + 731)->assertUnprocessable()
            ->assertJsonPath('errors.end.0', UpdateOperationRequest::TOO_LONG_MESSAGE);

        $fresh = $operation->fresh();
        $this->assertSame([self::MONDAY, self::MONDAY + 2, 1], [$fresh->start_half_day, $fresh->end_half_day, $fresh->version]);

        $update(self::MONDAY, self::MONDAY + Operation::MAX_HALF_DAYS)->assertOk()
            ->assertJsonPath('operation.end', self::MONDAY + 730);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function invalidUpdates(): array
    {
        return [
            'début absent' => [['start' => null], 'start'],
            'début textuel' => [['start' => 'lundi'], 'start'],
            'fin absente' => [['end' => null], 'end'],
            'fin décimale' => [['end' => 20.5], 'end'],
            'fin trop loin' => [['end' => 1_000_001], 'end'],
            'version absente' => [['version' => null], 'version'],
            'version nulle' => [['version' => 0], 'version'],
        ];
    }

    /**
     * @param  array<string, mixed>  $override
     */
    #[DataProvider('invalidUpdates')]
    public function test_invalid_update_is_refused_with_422(array $override, string $field): void
    {
        $operation = Operation::factory()->for($this->order)->between(self::MONDAY, self::MONDAY + 2)->create();

        $this->putJson(route('planning.operations.update', $operation), [
            'start' => self::MONDAY + 1, 'end' => self::MONDAY + 3, 'version' => 1, ...$override,
        ])->assertUnprocessable()->assertJsonValidationErrors($field);

        $this->assertSame(self::MONDAY, $operation->fresh()->start_half_day);
    }

    /**
     * D-7 : messages de validation en français, avec les libellés des
     * champs (« début », « fin »).
     */
    public function test_d7_validation_messages_are_in_french(): void
    {
        $operation = Operation::factory()->for($this->order)->between(self::MONDAY, self::MONDAY + 2)->create();

        $this->putJson(route('planning.operations.update', $operation), ['start' => 'x', 'end' => null, 'version' => 1])
            ->assertUnprocessable()
            ->assertJsonPath('errors.start.0', 'Le champ début doit être un nombre entier.')
            ->assertJsonPath('errors.end.0', 'Le champ fin est obligatoire.');
    }

    /**
     * D-5, LD4 : un déplacement conserve la durée ; l'OF et le type ne
     * changent pas, même s'ils sont envoyés.
     */
    public function test_d5_moving_keeps_the_duration_order_and_type(): void
    {
        $operation = Operation::factory()->for($this->order)->for($this->type)->between(self::MONDAY, self::MONDAY + 3)->create();
        $otherOrder = ManufacturingOrder::factory()->create();
        $otherType = OperationType::factory()->create();

        $this->putJson(route('planning.operations.update', $operation), [
            'start' => self::MONDAY + 5, 'end' => self::MONDAY + 8, 'version' => 1,
            'manufacturing_order_id' => $otherOrder->id, 'operation_type_id' => $otherType->id,
        ])->assertOk();

        $fresh = $operation->fresh();
        $this->assertSame(
            [$this->order->id, $this->type->id, self::MONDAY + 5, self::MONDAY + 8],
            [$fresh->manufacturing_order_id, $fresh->operation_type_id, $fresh->start_half_day, $fresh->end_half_day],
        );
    }

    /**
     * Enregistrement sans changement : succès, sans nouvelle version.
     */
    public function test_saving_without_change_keeps_the_version(): void
    {
        $operation = Operation::factory()->for($this->order)->between(self::MONDAY, self::MONDAY + 2)->create();

        $this->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY, 'end' => self::MONDAY + 2, 'version' => 1])
            ->assertOk()
            ->assertJsonPath('operation.version', 1);

        $this->assertSame(1, $operation->fresh()->version);
    }

    /**
     * D-8 : la suppression retire l'opération seule ; l'OF et ses autres
     * opérations restent.
     */
    public function test_d8_deletes_the_operation_only(): void
    {
        $operation = Operation::factory()->for($this->order)->create();
        $kept = Operation::factory()->for($this->order)->create();

        $this->deleteJson(route('planning.operations.destroy', $operation), ['version' => 1])
            ->assertOk()
            ->assertExactJson(['deleted' => true]);

        $this->assertModelMissing($operation);
        $this->assertModelExists($kept);
        $this->assertModelExists($this->order);
    }

    public function test_d8_deletion_requires_the_version(): void
    {
        $operation = Operation::factory()->for($this->order)->create();

        $this->deleteJson(route('planning.operations.destroy', $operation))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('version');

        $this->assertModelExists($operation);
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
     * D-17, G1 : les trois rôles créent, modifient et suppriment.
     */
    #[DataProvider('roles')]
    public function test_d17_every_role_can_edit_operations(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));

        $id = $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $this->order->id,
            'operation_type_id' => $this->type->id,
            'start' => self::MONDAY,
        ])->assertCreated()->json('operation.id');

        $this->putJson(route('planning.operations.update', $id), ['start' => self::MONDAY, 'end' => self::MONDAY + 4, 'version' => 1])
            ->assertOk();
        $this->deleteJson(route('planning.operations.destroy', $id), ['version' => 2])->assertOk();

        $this->assertDatabaseCount('operations', 0);
    }
}
