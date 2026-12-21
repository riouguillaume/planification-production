<?php

namespace Tests\Feature\Planning;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Journal des OF (spécification 002, lot C) : C-31, C-32, C-34 (libellés).
 */
class ManufacturingOrderAuditLogTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private const ORDER_EVENTS = [
        'manufacturing_order.created' => 'OF créé',
        'manufacturing_order.updated' => 'OF modifié',
        'manufacturing_order.completed' => 'OF terminé',
        'manufacturing_order.reopened' => 'OF rouvert',
        'manufacturing_order.deleted' => 'OF supprimé',
    ];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->accountWithRole(Role::User);
        $this->actingAs($this->user);
    }

    /**
     * C-31 : une entrée par création, modification, passage à terminé,
     * réouverture et suppression, avec l'auteur et l'OF (identifiant et
     * numéro) ; pour une modification, les seuls champs modifiés ; pour une
     * suppression, une seule entrée avec le nombre d'opérations.
     */
    public function test_c31_each_order_change_is_journaled(): void
    {
        $id = $this->postJson(route('planning.orders.store'), ['number' => 'OF-1', 'description' => 'Bride'])
            ->json('manufacturing_order.id');
        Operation::factory()->count(3)->for(ManufacturingOrder::query()->findOrFail($id))->create();

        $this->putJson(route('planning.orders.update', $id), ['number' => 'OF-2', 'description' => 'Bride', 'version' => 1])->assertOk();
        $this->putJson(route('planning.orders.update', $id), ['number' => 'OF-2', 'description' => '', 'version' => 2])->assertOk();
        $this->postJson(route('planning.orders.complete', $id), ['version' => 3])->assertOk();
        $this->deleteJson(route('planning.orders.reopen', $id), ['version' => 4])->assertOk();
        $this->deleteJson(route('planning.orders.destroy', $id), ['version' => 5])->assertOk();

        $entries = AuditLog::query()->orderBy('id')->get();

        $this->assertSame([
            AuditEvent::ManufacturingOrderCreated,
            AuditEvent::ManufacturingOrderUpdated,
            AuditEvent::ManufacturingOrderUpdated,
            AuditEvent::ManufacturingOrderCompleted,
            AuditEvent::ManufacturingOrderReopened,
            AuditEvent::ManufacturingOrderDeleted,
        ], $entries->pluck('event')->all());
        $this->assertSame([$this->user->id], $entries->pluck('actor_id')->unique()->values()->all());
        $this->assertNull($entries->pluck('target_user_id')->filter()->first());

        $this->assertSame(['id' => $id, 'label' => 'OF-1'], $entries[0]->metadata);
        // assertEquals : l'ordre des clés JSON n'est pas conservé par MySQL.
        $this->assertEquals(['id' => $id, 'label' => 'OF-2', 'number.old' => 'OF-1', 'number.new' => 'OF-2'], $entries[1]->metadata);
        $this->assertEquals(['id' => $id, 'label' => 'OF-2', 'description.old' => 'Bride', 'description.new' => null], $entries[2]->metadata);
        $this->assertSame(['id' => $id, 'label' => 'OF-2'], $entries[3]->metadata);
        $this->assertSame(['id' => $id, 'label' => 'OF-2'], $entries[4]->metadata);
        $this->assertEquals(['id' => $id, 'label' => 'OF-2', 'deleted_operations' => 3], $entries[5]->metadata);
    }

    /**
     * C-31 : enregistrement sans changement et tentatives refusées
     * (validation, version dépassée, OF disparu) : aucune entrée.
     */
    public function test_c31_refusals_and_saves_without_change_are_not_journaled(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1', 'description' => 'Bride']);
        ManufacturingOrder::factory()->create(['number' => 'OF-2']);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-1', 'description' => 'Bride', 'version' => 1])->assertOk();
        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-2', 'version' => 1])->assertUnprocessable();
        $this->postJson(route('planning.orders.store'), ['number' => ''])->assertUnprocessable();
        $this->postJson(route('planning.orders.complete', $order), ['version' => 7])->assertConflict();
        $this->deleteJson(route('planning.orders.destroy', 999999), ['version' => 1])->assertNotFound();

        $this->assertDatabaseCount('audit_logs', 0);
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
     * C-32, C-34 : les administrateurs voient les entrées des OF, en
     * français, et les filtrent par type d'événement.
     */
    #[DataProvider('administrators')]
    public function test_c32_administrators_see_and_filter_order_entries(Role $role): void
    {
        $id = $this->postJson(route('planning.orders.store'), ['number' => 'OF-1'])->json('manufacturing_order.id');
        $this->putJson(route('planning.orders.update', $id), ['number' => 'OF-77', 'version' => 1])->assertOk();
        $other = $this->postJson(route('planning.orders.store'), ['number' => 'OF-5'])->json('manufacturing_order.id');
        Operation::factory()->count(2)->for(ManufacturingOrder::query()->findOrFail($other))->create();
        $this->deleteJson(route('planning.orders.destroy', $other), ['version' => 1])->assertOk();

        $admin = $this->accountWithRole($role);

        $this->actingAsConfirmed($admin)
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSeeInOrder(['OF supprimé', $this->user->fullName(), 'OF-5', 'Opérations supprimées : 2'])
            ->assertSeeInOrder(['OF modifié', $this->user->fullName(), 'OF-77', 'Numéro : OF-1 → OF-77'])
            ->assertSeeInOrder(['OF créé', $this->user->fullName(), 'OF-1']);

        $response = $this->actingAsConfirmed($admin)
            ->get(route('admin.audit-log.index', ['event' => 'manufacturing_order.deleted']))
            ->assertOk()
            ->assertSee('<option value="manufacturing_order.deleted" selected>', false);
        $this->assertStringNotContainsString('OF-77', $response->getContent());
    }

    /**
     * C-32 : un utilisateur n'accède pas à la page Journal.
     */
    public function test_c32_user_cannot_open_the_audit_log(): void
    {
        $this->actingAsConfirmed($this->user)->get(route('admin.audit-log.index'))->assertForbidden();
    }

    /**
     * C-34 : libellés français des nouveaux événements.
     */
    public function test_c34_order_events_have_french_labels(): void
    {
        foreach (self::ORDER_EVENTS as $value => $label) {
            $this->assertSame($label, AuditEvent::from($value)->label());
        }
        $this->assertSame("Type d'opération archivé", AuditEvent::OperationTypeArchived->label());
    }
}
