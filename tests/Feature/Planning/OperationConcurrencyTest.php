<?php

namespace Tests\Feature\Planning;

use App\Actions\Planning\CreateOperation;
use App\Actions\Planning\DeleteOperation;
use App\Actions\Planning\UpdateOperation;
use App\Enums\Role;
use App\Exceptions\OperationMissing;
use App\Exceptions\OperationStale;
use App\Http\Requests\Planning\StoreOperationRequest;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Modifications simultanées des opérations (spécification 002, lot D, G8,
 * E14 octies, LD8 ; conception des lots D et E, § 3) : D-10 et D-11.
 */
class OperationConcurrencyTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private const MONDAY = 19726;

    private User $first;

    private User $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->first = $this->accountWithRole(Role::User);
        $this->second = $this->accountWithRole(Role::User);
    }

    /**
     * D-10 : le second enregistrement est refusé (409 « stale ») avec
     * l'opération actuelle, puis réussit avec la nouvelle version.
     */
    public function test_d10_stale_update_is_refused_with_the_current_operation_then_succeeds(): void
    {
        Exceptions::fake();
        $operation = Operation::factory()->between(self::MONDAY, self::MONDAY + 2)->create();

        $this->actingAs($this->first)
            ->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY, 'end' => self::MONDAY + 4, 'version' => 1])
            ->assertOk();

        $this->actingAs($this->second)
            ->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY + 1, 'end' => self::MONDAY + 2, 'version' => 1])
            ->assertConflict()
            ->assertExactJson([
                'message' => 'Cette opération a été modifiée par un autre utilisateur.',
                'code' => 'stale',
                'operation' => [
                    'id' => $operation->id,
                    'manufacturing_order_id' => $operation->manufacturing_order_id,
                    'operation_type_id' => $operation->operation_type_id,
                    'start' => self::MONDAY,
                    'end' => self::MONDAY + 4,
                    'comment' => null,
                    'version' => 2,
                    'people' => [],
                    'machines' => [],
                ],
            ]);

        $this->assertSame(self::MONDAY + 4, $operation->fresh()->end_half_day);

        $this->actingAs($this->second)
            ->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY + 1, 'end' => self::MONDAY + 2, 'version' => 2])
            ->assertOk()
            ->assertJsonPath('operation.version', 3);

        // Conflit métier : jamais consigné dans les journaux techniques.
        Exceptions::assertNotReported(OperationStale::class);
    }

    /**
     * D-10 : une suppression avec une version dépassée est refusée ;
     * l'opération reste.
     */
    public function test_d10_stale_deletion_is_refused(): void
    {
        $operation = Operation::factory()->between(self::MONDAY, self::MONDAY + 2)->create();
        $operation->forceFill(['version' => 2])->save();

        $this->actingAs($this->first)
            ->deleteJson(route('planning.operations.destroy', $operation), ['version' => 1])
            ->assertConflict()
            ->assertJsonPath('code', 'stale')
            ->assertJsonPath('operation.version', 2);

        $this->assertModelExists($operation);
    }

    /**
     * D-10 : opération supprimée entre-temps : 404 « Cette opération
     * n'existe plus. » pour une modification comme pour une suppression.
     */
    public function test_d10_operation_deleted_meanwhile_answers_404(): void
    {
        $operation = Operation::factory()->create();
        $operation->delete();

        $this->actingAs($this->first)
            ->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY, 'end' => self::MONDAY + 1, 'version' => 1])
            ->assertNotFound()
            ->assertExactJson(['message' => "Cette opération n'existe plus.", 'code' => 'missing']);
        $this->actingAs($this->first)
            ->deleteJson(route('planning.operations.destroy', $operation), ['version' => 1])
            ->assertNotFound()
            ->assertExactJson(['message' => "Cette opération n'existe plus.", 'code' => 'missing']);
    }

    /**
     * D-10 : disparition et version dépassée constatées sous verrou, après
     * la liaison de la route.
     */
    public function test_d10_actions_check_existence_and_version_under_lock(): void
    {
        $operation = Operation::factory()->between(self::MONDAY, self::MONDAY + 2)->create();

        $this->assertThrows(
            fn () => app(UpdateOperation::class)($operation, self::MONDAY, self::MONDAY + 3, 5, $this->first),
            OperationStale::class,
        );

        Operation::query()->whereKey($operation->id)->delete();

        $this->assertThrows(
            fn () => app(UpdateOperation::class)($operation, self::MONDAY, self::MONDAY + 3, 1, $this->first),
            OperationMissing::class,
        );
        $this->assertThrows(
            fn () => app(DeleteOperation::class)($operation, 1, $this->first),
            OperationMissing::class,
        );
    }

    /**
     * D-3, C-27 : type archivé entre la validation et l'écriture : refus de
     * validation constaté sous verrou par l'action.
     */
    public function test_type_archived_after_validation_is_refused_by_the_action(): void
    {
        $order = ManufacturingOrder::factory()->create();
        $type = OperationType::factory()->archived()->create();

        $this->assertThrows(
            fn () => app(CreateOperation::class)($order->id, $type->id, self::MONDAY, $this->first),
            ValidationException::class,
            StoreOperationRequest::UNAVAILABLE_TYPE_MESSAGE,
        );
        $this->assertDatabaseCount('operations', 0);
    }

    /**
     * D-11, C-26 : créer, modifier, supprimer une opération ne change pas la
     * version de son OF ; une modification de l'OF ouverte avant reste
     * enregistrable.
     */
    public function test_d11_operation_writes_do_not_change_the_order_version(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-12']);
        $type = OperationType::factory()->create();

        $id = $this->actingAs($this->first)->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $order->id, 'operation_type_id' => $type->id, 'start' => self::MONDAY,
        ])->assertCreated()->json('operation.id');
        $this->putJson(route('planning.operations.update', $id), ['start' => self::MONDAY, 'end' => self::MONDAY + 6, 'version' => 1])
            ->assertOk();
        $this->deleteJson(route('planning.operations.destroy', $id), ['version' => 2])->assertOk();

        $this->assertSame(1, $order->fresh()->version);

        $this->actingAs($this->second)
            ->putJson(route('planning.orders.update', $order), ['number' => 'OF-12', 'description' => 'Bride', 'version' => 1])
            ->assertOk();
    }
}
