<?php

namespace Tests\Feature\Settings;

use App\Actions\Settings\DeleteOperationType;
use App\Actions\Settings\RestoreOperationType;
use App\Actions\Settings\UpdateOperationType;
use App\Enums\OperationColor;
use App\Enums\Role;
use App\Exceptions\SettingsItemMissing;
use App\Models\OperationType;
use App\Models\User;
use App\Rules\UniqueOperationTypeName;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Modifications simultanées du paramétrage (spécification 002, lot A) :
 * critère A-21 (le dernier enregistrement l'emporte, G8, A8) et élément
 * supprimé entre-temps (QA9).
 */
class SettingsConcurrencyTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    private User $first;

    private User $second;

    protected function setUp(): void
    {
        parent::setUp();

        $this->first = $this->accountWithRole(Role::User);
        $this->second = $this->accountWithRole(Role::Admin);
    }

    public function test_a21_last_operation_type_save_wins(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);

        // Les deux utilisateurs ont ouvert la fiche, puis enregistrent l'un après l'autre.
        $this->actingAs($this->first)->get(route('settings.operation-types.edit', $type))->assertOk();
        $this->actingAs($this->second)->get(route('settings.operation-types.edit', $type))->assertOk();

        $this->actingAs($this->first)
            ->put(route('settings.operation-types.update', $type), ['name' => 'Fraisage', 'color' => 'green'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->second)
            ->put(route('settings.operation-types.update', $type), ['name' => 'Tournage', 'color' => 'yellow'])
            ->assertSessionHasNoErrors();

        $type->refresh();
        $this->assertSame('Tournage', $type->name);
        $this->assertSame(OperationColor::Yellow, $type->color);
    }

    public function test_a21_uniqueness_is_checked_at_each_save(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage']);
        $other = OperationType::factory()->create(['name' => 'Montage']);

        // Le premier renomme l'autre type ; le second tente ensuite de prendre ce nom.
        $this->actingAs($this->first)
            ->put(route('settings.operation-types.update', $other), ['name' => 'Fraisage', 'color' => 'blue'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->second)
            ->put(route('settings.operation-types.update', $type), ['name' => 'fraisage', 'color' => 'blue'])
            ->assertSessionHasErrors(['name' => UniqueOperationTypeName::ACTIVE_MESSAGE]);

        $this->assertSame('Usinage', $type->fresh()->name);
    }

    /**
     * QA9 : le type a été supprimé par un autre utilisateur avant l'envoi.
     */
    public function test_qa9_operation_type_deleted_meanwhile_is_reported_and_the_list_reloaded(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage']);
        $archived = OperationType::factory()->archived()->create(['name' => 'Pliage']);

        $this->actingAs($this->first)->delete(route('settings.operation-types.destroy', $type));
        $this->actingAs($this->first)->delete(route('settings.operation-types.destroy', $archived));

        $requests = [
            ['GET', route('settings.operation-types.edit', $type), []],
            ['PUT', route('settings.operation-types.update', $type), ['name' => 'Fraisage', 'color' => 'blue']],
            ['DELETE', route('settings.operation-types.destroy', $type), []],
            ['POST', route('settings.operation-types.restore', $archived), []],
        ];

        foreach ($requests as [$method, $uri, $data]) {
            $this->actingAs($this->second)->call($method, $uri, $data)
                ->assertRedirect(route('settings.operation-types.index'))
                ->assertSessionHas('error', SettingsItemMissing::MESSAGE);
        }

        $this->assertDatabaseCount('operation_types', 0);

        $this->actingAs($this->second)
            ->withSession(['error' => SettingsItemMissing::MESSAGE])
            ->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertSee('Cet élément n&#039;existe plus', false);
    }

    /**
     * QA9 : suppression survenue entre la liaison de la route et l'écriture
     * (relecture sous verrou dans l'action).
     */
    public function test_qa9_actions_refuse_an_operation_type_deleted_after_binding(): void
    {
        $actions = [
            fn (OperationType $type) => app(UpdateOperationType::class)($type, ['name' => 'Fraisage', 'color' => OperationColor::Blue], $this->first),
            fn (OperationType $type) => app(DeleteOperationType::class)($type, $this->first),
            fn (OperationType $type) => app(RestoreOperationType::class)($type, $this->first),
        ];

        foreach ($actions as $action) {
            $type = OperationType::factory()->archived()->create();
            OperationType::query()->whereKey($type->id)->delete();

            try {
                $action($type);
                $this->fail('Élément disparu non signalé.');
            } catch (SettingsItemMissing $exception) {
                $this->assertSame(SettingsItemMissing::MESSAGE, $exception->getMessage());
            }
        }

        $this->assertDatabaseCount('operation_types', 0);
        $this->assertDatabaseCount('audit_logs', 0);
    }
}
