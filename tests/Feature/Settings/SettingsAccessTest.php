<?php

namespace Tests\Feature\Settings;

use App\Enums\OperationColor;
use App\Enums\Role;
use App\Models\Machine;
use App\Models\OperationType;
use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Accès au paramétrage (spécification 002, lot A) : critères A-1 et A-2,
 * pour les types d'opérations, les personnes et les machines.
 */
class SettingsAccessTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /**
     * A-1 : visiteur non connecté renvoyé vers la connexion, sans effet.
     */
    public function test_guest_is_redirected_to_login_and_nothing_changes(): void
    {
        $items = $this->createItems();

        foreach ($this->settingsRequests($items) as [$method, $uri, $data]) {
            $this->call($method, $uri, $data)->assertRedirect(route('login'));
        }

        $this->assertNothingChanged($items);
    }

    /**
     * A-1 : compte connecté sans double authentification confirmée renvoyé
     * vers l'activation du TOTP, sans effet.
     */
    public function test_account_without_confirmed_totp_is_redirected_to_setup_and_nothing_changes(): void
    {
        $user = User::factory()->state(['role' => Role::SuperAdmin])->create();
        $items = $this->createItems();

        foreach ($this->settingsRequests($items) as [$method, $uri, $data]) {
            $this->actingAs($user)->call($method, $uri, $data)->assertRedirect(route('two-factor.setup'));
        }

        $this->assertNothingChanged($items);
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
     * A-2 : chaque rôle consulte, crée, modifie, rétablit et supprime un
     * type d'opération, sans confirmation du mot de passe.
     */
    #[DataProvider('roles')]
    public function test_every_role_manages_operation_types(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));

        $this->get(route('settings.operation-types.index'))->assertOk();
        $this->get(route('settings.operation-types.create'))->assertOk();

        $this->post(route('settings.operation-types.store'), ['name' => 'Usinage', 'color' => '#0072B2'])
            ->assertRedirect(route('settings.operation-types.index'));
        $type = OperationType::query()->where('name', 'Usinage')->firstOrFail();

        $this->get(route('settings.operation-types.edit', $type))->assertOk();
        $this->put(route('settings.operation-types.update', $type), ['name' => 'Montage', 'color' => '#009E73'])
            ->assertRedirect(route('settings.operation-types.index'));
        $this->assertSame('Montage', $type->fresh()->name);

        $archived = OperationType::factory()->archived()->create();
        $this->post(route('settings.operation-types.restore', $archived))
            ->assertRedirect(route('settings.operation-types.index'));
        $this->assertFalse($archived->fresh()->isArchived());

        $this->delete(route('settings.operation-types.destroy', $type))
            ->assertRedirect(route('settings.operation-types.index'));
        $this->assertModelMissing($type);
    }

    /**
     * A-2 : chaque rôle consulte, crée, modifie et supprime une personne.
     */
    #[DataProvider('roles')]
    public function test_every_role_manages_people(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));

        $this->get(route('settings.people.index'))->assertOk();
        $this->get(route('settings.people.create'))->assertOk();

        $this->post(route('settings.people.store'), ['last_name' => 'Martin', 'first_name' => 'Claire'])
            ->assertRedirect(route('settings.people.index'));
        $person = Person::query()->sole();

        $this->get(route('settings.people.edit', $person))->assertOk();
        $this->put(route('settings.people.update', $person), ['last_name' => 'Durand', 'first_name' => 'Claire'])
            ->assertRedirect(route('settings.people.index'));
        $this->assertSame('Durand', $person->fresh()->last_name);

        $this->delete(route('settings.people.destroy', $person))->assertRedirect(route('settings.people.index'));
        $this->assertModelMissing($person);
    }

    /**
     * A-2 : chaque rôle consulte, crée, modifie et supprime une machine.
     */
    #[DataProvider('roles')]
    public function test_every_role_manages_machines(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));

        $this->get(route('settings.machines.index'))->assertOk();
        $this->get(route('settings.machines.create'))->assertOk();

        $this->post(route('settings.machines.store'), ['name' => 'Tour', 'description' => 'CN'])
            ->assertRedirect(route('settings.machines.index'));
        $machine = Machine::query()->sole();

        $this->get(route('settings.machines.edit', $machine))->assertOk();
        $this->put(route('settings.machines.update', $machine), ['name' => 'Fraiseuse', 'description' => ''])
            ->assertRedirect(route('settings.machines.index'));
        $this->assertSame('Fraiseuse', $machine->fresh()->name);

        $this->delete(route('settings.machines.destroy', $machine))->assertRedirect(route('settings.machines.index'));
        $this->assertModelMissing($machine);
    }

    public function test_settings_entry_is_shown_to_every_role_and_marked_active(): void
    {
        foreach ([Role::SuperAdmin, Role::Admin, Role::User] as $role) {
            $this->actingAs($this->accountWithRole($role))
                ->get(route('planning.index'))
                ->assertOk()
                ->assertSee('href="'.route('settings.operation-types.index').'"', false)
                ->assertSee('Paramétrage');
        }

        foreach (['settings.operation-types.index' => "Types d'opérations", 'settings.people.index' => 'Personnes', 'settings.machines.index' => 'Machines'] as $route => $tab) {
            $this->get(route($route))
                ->assertOk()
                ->assertSeeInOrder(['aria-current="page"', 'Paramétrage'], false)
                ->assertSeeInOrder(['aria-label="Paramétrage"', 'aria-current="page"', $tab], false);
        }
    }

    /**
     * @return array{type: OperationType, archived: OperationType, person: Person, machine: Machine}
     */
    private function createItems(): array
    {
        return [
            'type' => OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]),
            'archived' => OperationType::factory()->archived()->create(['name' => 'Pliage']),
            'person' => Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']),
            'machine' => Machine::factory()->create(['name' => 'Tour']),
        ];
    }

    /**
     * @param  array{type: OperationType, archived: OperationType, person: Person, machine: Machine}  $items
     */
    private function assertNothingChanged(array $items): void
    {
        $this->assertDatabaseCount('operation_types', 2);
        $this->assertDatabaseCount('people', 1);
        $this->assertDatabaseCount('machines', 1);
        $this->assertSame('Usinage', $items['type']->fresh()->name);
        $this->assertTrue($items['archived']->fresh()->isArchived());
        $this->assertSame('Martin', $items['person']->fresh()->last_name);
        $this->assertSame('Tour', $items['machine']->fresh()->name);
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * @param  array{type: OperationType, archived: OperationType, person: Person, machine: Machine}  $items
     * @return list<array{string, string, array<string, string>}>
     */
    private function settingsRequests(array $items): array
    {
        return [
            ['GET', route('settings.operation-types.index'), []],
            ['GET', route('settings.operation-types.create'), []],
            ['GET', route('settings.operation-types.edit', $items['type']), []],
            ['POST', route('settings.operation-types.store'), ['name' => 'Nouveau', 'color' => '#0072B2']],
            ['PUT', route('settings.operation-types.update', $items['type']), ['name' => 'Modifié', 'color' => '#009E73']],
            ['POST', route('settings.operation-types.restore', $items['archived']), []],
            ['DELETE', route('settings.operation-types.destroy', $items['type']), []],

            ['GET', route('settings.people.index'), []],
            ['GET', route('settings.people.create'), []],
            ['GET', route('settings.people.edit', $items['person']), []],
            ['POST', route('settings.people.store'), ['last_name' => 'Durand', 'first_name' => 'Zoé']],
            ['PUT', route('settings.people.update', $items['person']), ['last_name' => 'Durand', 'first_name' => 'Zoé']],
            ['DELETE', route('settings.people.destroy', $items['person']), []],

            ['GET', route('settings.machines.index'), []],
            ['GET', route('settings.machines.create'), []],
            ['GET', route('settings.machines.edit', $items['machine']), []],
            ['POST', route('settings.machines.store'), ['name' => 'Scie']],
            ['PUT', route('settings.machines.update', $items['machine']), ['name' => 'Scie']],
            ['DELETE', route('settings.machines.destroy', $items['machine']), []],
        ];
    }
}
