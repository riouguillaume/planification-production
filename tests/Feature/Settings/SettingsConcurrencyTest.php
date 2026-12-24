<?php

namespace Tests\Feature\Settings;

use App\Actions\Settings\DeleteMachine;
use App\Actions\Settings\DeleteOperationType;
use App\Actions\Settings\DeletePerson;
use App\Actions\Settings\RestoreOperationType;
use App\Actions\Settings\UpdateMachine;
use App\Actions\Settings\UpdateOperationType;
use App\Actions\Settings\UpdatePerson;
use App\Enums\OperationColor;
use App\Enums\Role;
use App\Exceptions\SettingsItemMissing;
use App\Models\Machine;
use App\Models\OperationType;
use App\Models\Person;
use App\Models\User;
use App\Rules\UniqueMachineName;
use App\Rules\UniqueOperationTypeName;
use Illuminate\Contracts\Debug\ExceptionHandler;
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
            ->put(route('settings.operation-types.update', $type), ['name' => 'Fraisage', 'color' => '#009E73'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->second)
            ->put(route('settings.operation-types.update', $type), ['name' => 'Tournage', 'color' => '#F0E442'])
            ->assertSessionHasNoErrors();

        $type->refresh();
        $this->assertSame('Tournage', $type->name);
        $this->assertSame(OperationColor::Yellow->value, $type->color);
    }

    public function test_a21_uniqueness_is_checked_at_each_save(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage']);
        $other = OperationType::factory()->create(['name' => 'Montage']);

        // Le premier renomme l'autre type ; le second tente ensuite de prendre ce nom.
        $this->actingAs($this->first)
            ->put(route('settings.operation-types.update', $other), ['name' => 'Fraisage', 'color' => '#0072B2'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->second)
            ->put(route('settings.operation-types.update', $type), ['name' => 'fraisage', 'color' => '#0072B2'])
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
            ['PUT', route('settings.operation-types.update', $type), ['name' => 'Fraisage', 'color' => '#0072B2']],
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
            fn (OperationType $type) => app(UpdateOperationType::class)($type, ['name' => 'Fraisage', 'color' => '#0072B2'], $this->first),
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

    /**
     * QA9 : l'élément disparaît entre la liaison de la route et l'action
     * métier (la ligne est supprimée quand le contrôleur obtient l'action,
     * après la liaison). La réponse HTTP rendue par l'exception est celle de
     * la liaison : retour à la liste avec le message (404 JSON), et
     * l'exception n'est pas consignée dans les journaux techniques.
     */
    public function test_qa9_action_refusal_is_rendered_as_a_message_and_not_reported(): void
    {
        $cases = [
            [UpdateOperationType::class, OperationType::class, 'PUT', 'settings.operation-types.update', ['name' => 'Fraisage', 'color' => '#0072B2'], 'settings.operation-types.index'],
            [DeleteOperationType::class, OperationType::class, 'DELETE', 'settings.operation-types.destroy', [], 'settings.operation-types.index'],
            [RestoreOperationType::class, OperationType::class, 'POST', 'settings.operation-types.restore', [], 'settings.operation-types.index'],
            [UpdatePerson::class, Person::class, 'PUT', 'settings.people.update', ['last_name' => 'Durand', 'first_name' => 'Zoé'], 'settings.people.index'],
            [DeletePerson::class, Person::class, 'DELETE', 'settings.people.destroy', [], 'settings.people.index'],
            [UpdateMachine::class, Machine::class, 'PUT', 'settings.machines.update', ['name' => 'Scie'], 'settings.machines.index'],
            [DeleteMachine::class, Machine::class, 'DELETE', 'settings.machines.destroy', [], 'settings.machines.index'],
        ];

        foreach ($cases as [$action, $model, $method, $route, $data, $index]) {
            foreach ([false, true] as $json) {
                $item = $model === OperationType::class
                    ? OperationType::factory()->archived()->create()
                    : $model::factory()->create();
                $this->app->resolving($action, fn () => $model::query()->whereKey($item->getKey())->delete());

                $response = $json
                    ? $this->actingAs($this->second)->json($method, route($route, $item), $data)
                    : $this->actingAs($this->second)->call($method, route($route, $item), $data);

                if ($json) {
                    $response->assertNotFound()->assertExactJson(['message' => SettingsItemMissing::MESSAGE]);
                } else {
                    $response->assertRedirect(route($index))->assertSessionHas('error', SettingsItemMissing::MESSAGE);
                }

                $this->assertModelMissing($item);
            }
        }

        $this->assertDatabaseCount('audit_logs', 0);
        $this->assertFalse(app(ExceptionHandler::class)->shouldReport(new SettingsItemMissing('settings.people.index')));
    }

    public function test_a21_last_person_save_wins(): void
    {
        $person = Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);

        $this->actingAs($this->first)->get(route('settings.people.edit', $person))->assertOk();
        $this->actingAs($this->second)->get(route('settings.people.edit', $person))->assertOk();

        $this->actingAs($this->first)
            ->put(route('settings.people.update', $person), ['last_name' => 'Durand', 'first_name' => 'Claire'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->second)
            ->put(route('settings.people.update', $person), ['last_name' => 'Martin', 'first_name' => 'Zoé'])
            ->assertSessionHasNoErrors();

        $person->refresh();
        $this->assertSame('Martin', $person->last_name);
        $this->assertSame('Zoé', $person->first_name);
    }

    public function test_a21_last_machine_save_wins_and_uniqueness_is_checked_at_each_save(): void
    {
        $machine = Machine::factory()->create(['name' => 'Tour', 'description' => null]);
        $other = Machine::factory()->create(['name' => 'Scie']);

        $this->actingAs($this->first)
            ->put(route('settings.machines.update', $machine), ['name' => 'Tour CN', 'description' => 'Mazak'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->second)
            ->put(route('settings.machines.update', $machine), ['name' => 'Tour 2', 'description' => 'Haas'])
            ->assertSessionHasNoErrors();

        $machine->refresh();
        $this->assertSame('Tour 2', $machine->name);
        $this->assertSame('Haas', $machine->description);

        $this->actingAs($this->first)
            ->put(route('settings.machines.update', $other), ['name' => 'tour 2'])
            ->assertSessionHasErrors(['name' => UniqueMachineName::MESSAGE]);
    }

    /**
     * QA9 : personne ou machine supprimée par un autre utilisateur avant l'envoi.
     */
    public function test_qa9_person_or_machine_deleted_meanwhile_is_reported_and_the_list_reloaded(): void
    {
        $person = Person::factory()->create();
        $machine = Machine::factory()->create();

        $this->actingAs($this->first)->delete(route('settings.people.destroy', $person));
        $this->actingAs($this->first)->delete(route('settings.machines.destroy', $machine));

        $requests = [
            ['GET', route('settings.people.edit', $person), [], 'settings.people.index'],
            ['PUT', route('settings.people.update', $person), ['last_name' => 'Durand', 'first_name' => 'Zoé'], 'settings.people.index'],
            ['DELETE', route('settings.people.destroy', $person), [], 'settings.people.index'],
            ['GET', route('settings.machines.edit', $machine), [], 'settings.machines.index'],
            ['PUT', route('settings.machines.update', $machine), ['name' => 'Scie'], 'settings.machines.index'],
            ['DELETE', route('settings.machines.destroy', $machine), [], 'settings.machines.index'],
        ];

        foreach ($requests as [$method, $uri, $data, $index]) {
            $this->actingAs($this->second)->call($method, $uri, $data)
                ->assertRedirect(route($index))
                ->assertSessionHas('error', SettingsItemMissing::MESSAGE);
        }

        $this->assertDatabaseCount('people', 0);
        $this->assertDatabaseCount('machines', 0);
    }

    /**
     * QA9 : suppression entre la liaison de la route et l'écriture.
     */
    public function test_qa9_actions_refuse_a_person_or_machine_deleted_after_binding(): void
    {
        $actions = [
            fn () => app(UpdatePerson::class)($this->deletedPerson(), ['last_name' => 'Durand', 'first_name' => 'Zoé'], $this->first),
            fn () => app(DeletePerson::class)($this->deletedPerson(), $this->first),
            fn () => app(UpdateMachine::class)($this->deletedMachine(), ['name' => 'Scie', 'description' => null], $this->first),
            fn () => app(DeleteMachine::class)($this->deletedMachine(), $this->first),
        ];

        foreach ($actions as $action) {
            try {
                $action();
                $this->fail('Élément disparu non signalé.');
            } catch (SettingsItemMissing $exception) {
                $this->assertSame(SettingsItemMissing::MESSAGE, $exception->getMessage());
            }
        }

        $this->assertDatabaseCount('audit_logs', 0);
    }

    private function deletedPerson(): Person
    {
        $person = Person::factory()->create();
        Person::query()->whereKey($person->id)->delete();

        return $person;
    }

    private function deletedMachine(): Machine
    {
        $machine = Machine::factory()->create();
        Machine::query()->whereKey($machine->id)->delete();

        return $machine;
    }
}
