<?php

namespace Tests\Feature\Planning;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Journal des opérations (spécification 002, lot D : LD9) : D-12.
 */
class OperationAuditLogTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /**
     * Lundi 4 janvier 2027, matin.
     */
    private const MONDAY = 19726;

    private User $user;

    private ManufacturingOrder $order;

    private OperationType $type;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->accountWithRole(Role::User);
        $this->actingAs($this->user);
        $this->order = ManufacturingOrder::factory()->create(['number' => 'OF-12']);
        $this->type = OperationType::factory()->create(['name' => 'Usinage']);
    }

    /**
     * D-12 : une entrée par création, modification et suppression, avec
     * l'auteur, l'OF, le type et la période ; pour une modification,
     * l'ancienne et la nouvelle période.
     */
    public function test_d12_each_operation_change_is_journaled(): void
    {
        $id = $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $this->order->id, 'operation_type_id' => $this->type->id, 'start' => self::MONDAY,
        ])->assertCreated()->json('operation.id');
        $this->putJson(route('planning.operations.update', $id), ['start' => self::MONDAY, 'end' => self::MONDAY + 4, 'version' => 1])
            ->assertOk();
        $this->deleteJson(route('planning.operations.destroy', $id), ['version' => 2])->assertOk();

        $entries = AuditLog::query()->orderBy('id')->get();

        $this->assertSame(
            [AuditEvent::OperationCreated, AuditEvent::OperationUpdated, AuditEvent::OperationDeleted],
            $entries->pluck('event')->all(),
        );
        $this->assertSame([$this->user->id], $entries->pluck('actor_id')->unique()->values()->all());
        $this->assertNull($entries->pluck('target_user_id')->filter()->first());

        // assertEquals : l'ordre des clés JSON n'est pas conservé par MySQL.
        $this->assertEquals([
            'id' => $id, 'manufacturing_order_number' => 'OF-12', 'operation_type' => 'Usinage',
            'period' => 'le lun. 4 janv. 2027 matin',
        ], $entries[0]->metadata);
        $this->assertEquals([
            'id' => $id, 'manufacturing_order_number' => 'OF-12', 'operation_type' => 'Usinage',
            'old_period' => 'le lun. 4 janv. 2027 matin',
            'new_period' => 'du lun. 4 janv. 2027 matin au mar. 5 janv. 2027 après-midi',
        ], $entries[1]->metadata);
        $this->assertEquals([
            'id' => $id, 'manufacturing_order_number' => 'OF-12', 'operation_type' => 'Usinage',
            'period' => 'du lun. 4 janv. 2027 matin au mar. 5 janv. 2027 après-midi',
        ], $entries[2]->metadata);
    }

    /**
     * D-12 : enregistrement sans changement et tentatives refusées
     * (validation, version dépassée, opération ou OF disparus) : aucune
     * entrée.
     */
    public function test_d12_refusals_and_saves_without_change_are_not_journaled(): void
    {
        $operation = Operation::factory()->for($this->order)->between(self::MONDAY, self::MONDAY + 2)->create();
        $archived = OperationType::factory()->archived()->create();

        $this->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY, 'end' => self::MONDAY + 2, 'version' => 1])->assertOk();
        $this->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY, 'end' => self::MONDAY, 'version' => 1])->assertUnprocessable();
        $this->putJson(route('planning.operations.update', $operation), ['start' => self::MONDAY, 'end' => self::MONDAY + 3, 'version' => 9])->assertConflict();
        $this->deleteJson(route('planning.operations.destroy', $operation), ['version' => 9])->assertConflict();
        $this->deleteJson(route('planning.operations.destroy', 999999), ['version' => 1])->assertNotFound();
        $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $this->order->id, 'operation_type_id' => $archived->id, 'start' => self::MONDAY,
        ])->assertUnprocessable();
        $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => 999999, 'operation_type_id' => $this->type->id, 'start' => self::MONDAY,
        ])->assertNotFound();

        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * C-31 conservé : la suppression d'un OF reste une seule entrée, sans
     * entrée par opération.
     */
    public function test_deleting_an_order_does_not_journal_each_operation(): void
    {
        Operation::factory()->count(2)->for($this->order)->create();

        $this->deleteJson(route('planning.orders.destroy', $this->order), ['version' => 1])->assertOk();

        $this->assertSame([AuditEvent::ManufacturingOrderDeleted], AuditLog::query()->pluck('event')->all());
    }

    /**
     * @return array<string, array{Role}>
     */
    public static function administrators(): array
    {
        return [
            'super administrateur' => [Role::SuperAdmin],
            'administrateur' => [Role::Admin],
        ];
    }

    /**
     * D-12 : les administrateurs voient les entrées en français et les
     * filtrent par type d'événement.
     */
    #[DataProvider('administrators')]
    public function test_d12_administrators_see_and_filter_operation_entries(Role $role): void
    {
        $id = $this->postJson(route('planning.operations.store'), [
            'manufacturing_order_id' => $this->order->id, 'operation_type_id' => $this->type->id, 'start' => self::MONDAY,
        ])->json('operation.id');
        $this->putJson(route('planning.operations.update', $id), ['start' => self::MONDAY + 2, 'end' => self::MONDAY + 3, 'version' => 1])
            ->assertOk();
        $this->deleteJson(route('planning.operations.destroy', $id), ['version' => 2])->assertOk();

        $admin = $this->accountWithRole($role);

        // L'ordre des détails d'une entrée suit celui des clés JSON rendu
        // par MySQL : seule leur présence est vérifiée.
        $this->actingAsConfirmed($admin)
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSeeInOrder(['Opération supprimée', $this->user->fullName(), 'OF-12'])
            ->assertSeeInOrder(['Opération modifiée', $this->user->fullName(), 'OF-12'])
            ->assertSeeInOrder(['Opération créée', $this->user->fullName(), 'OF-12'])
            ->assertSee("Type d'opération : Usinage")
            ->assertSee('Période : le mar. 5 janv. 2027 matin')
            ->assertSee('Ancienne période : le lun. 4 janv. 2027 matin')
            ->assertSee('Nouvelle période : le mar. 5 janv. 2027 matin')
            ->assertSee('Période : le lun. 4 janv. 2027 matin')
            ->assertDontSee('manufacturing_order_number');

        $response = $this->actingAsConfirmed($admin)
            ->get(route('admin.audit-log.index', ['event' => 'operation.updated']))
            ->assertOk()
            ->assertSee('<option value="operation.updated" selected>', false);
        $this->assertStringNotContainsString('Opération supprimée</td>', $response->getContent());
        $this->assertStringNotContainsString('Opération créée</td>', $response->getContent());
        $this->assertStringContainsString('Nouvelle période', $response->getContent());
    }

    /**
     * D-12 : libellés français des nouveaux événements.
     */
    public function test_d12_operation_events_have_french_labels(): void
    {
        $this->assertSame('Opération créée', AuditEvent::from('operation.created')->label());
        $this->assertSame('Opération modifiée', AuditEvent::from('operation.updated')->label());
        $this->assertSame('Opération supprimée', AuditEvent::from('operation.deleted')->label());
    }
}
