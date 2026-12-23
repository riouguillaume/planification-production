<?php

namespace Tests\Feature\Settings;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Http\Controllers\Settings\OperationTypeController;
use App\Models\AuditLog;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use App\Models\User;
use App\Support\HalfDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Archivage d'un type d'opération utilisé (E16, A3, QA4, QC30 ; critère
 * C-42, qui reprend A-12, avancé au lot C).
 */
class OperationTypeArchivingTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->accountWithRole(Role::User);
        $this->actingAs($this->user);
    }

    /**
     * C-42 : un type utilisé (y compris par un OF terminé) est archivé, pas
     * supprimé ; message adapté ; journal « Type d'opération archivé » ;
     * il reste listé comme archivé et peut être rétabli.
     */
    public function test_c42_deleting_a_used_type_archives_it(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage']);
        $operation = Operation::factory()
            ->for(ManufacturingOrder::factory()->completed())
            ->for($type)
            ->create();

        $this->delete(route('settings.operation-types.destroy', $type))
            ->assertRedirect(route('settings.operation-types.index'))
            ->assertSessionHas('status', OperationTypeController::ARCHIVED_MESSAGE);

        $this->assertTrue($type->fresh()->isArchived());
        $this->assertModelExists($operation);
        $this->assertFalse(OperationType::query()->active()->whereKey($type->id)->exists());

        $entry = AuditLog::query()->sole();
        $this->assertSame(AuditEvent::OperationTypeArchived, $entry->event);
        $this->assertSame(['id' => $type->id, 'label' => 'Usinage'], $entry->metadata);

        $this->post(route('settings.operation-types.restore', $type))->assertSessionHasNoErrors();
        $this->assertFalse($type->fresh()->isArchived());
    }

    /**
     * C-42 : les opérations d'un type archivé restent affichées sur la
     * frise avec son nom et sa couleur.
     */
    public function test_c42_operations_of_an_archived_type_stay_on_the_planning(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage']);
        $operation = Operation::factory()->for($type)->between(HalfDay::today(), HalfDay::today() + 2)->create();

        $this->delete(route('settings.operation-types.destroy', $type));

        $window = $this->getJson(route('planning.window'))->assertOk();
        $this->assertContains($operation->id, array_column($window->json('operations'), 'id'));
        $this->assertContains(
            ['id' => $type->id, 'name' => 'Usinage', 'color' => $type->color->value, 'archived' => true],
            $window->json('operation_types'),
        );
    }

    /**
     * QA5 : un type utilisé déjà archivé n'est pas supprimé ; rien n'est
     * journalisé (aucun changement).
     */
    public function test_c42_deleting_an_archived_used_type_keeps_it(): void
    {
        $type = OperationType::factory()->archived()->create();
        Operation::factory()->for($type)->create();

        $this->delete(route('settings.operation-types.destroy', $type))
            ->assertSessionHas('status', OperationTypeController::ARCHIVED_MESSAGE);

        $this->assertModelExists($type);
        $this->assertTrue($type->fresh()->isArchived());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * C-42, A-10 : un type référencé par aucune opération reste réellement
     * supprimé, même si un autre type est utilisé.
     */
    public function test_c42_an_unused_type_is_still_really_deleted(): void
    {
        Operation::factory()->for(OperationType::factory()->create(['name' => 'Soudage']))->create();
        $unused = OperationType::factory()->create(['name' => 'Usinage']);

        $this->delete(route('settings.operation-types.destroy', $unused))
            ->assertSessionHas('status', "Type d'opération supprimé.");

        $this->assertModelMissing($unused);
        $this->assertSame(AuditEvent::OperationTypeDeleted, AuditLog::query()->sole()->event);
    }
}
