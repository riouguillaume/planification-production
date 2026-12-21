<?php

namespace Tests\Feature\Settings;

use App\Enums\OperationColor;
use App\Enums\Role;
use App\Models\OperationType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Accès au paramétrage (spécification 002, lot A) : critères A-1 et A-2.
 */
class SettingsAccessTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    /**
     * A-1 : visiteur non connecté renvoyé vers la connexion, sans effet.
     */
    public function test_guest_is_redirected_to_login_and_nothing_changes(): void
    {
        $type = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);
        $archived = OperationType::factory()->archived()->create(['name' => 'Pliage']);

        foreach ($this->operationTypeRequests($type, $archived) as [$method, $uri, $data]) {
            $this->call($method, $uri, $data)->assertRedirect(route('login'));
        }

        $this->assertDatabaseCount('operation_types', 2);
        $this->assertSame('Usinage', $type->fresh()->name);
        $this->assertTrue($archived->fresh()->isArchived());
        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * A-1 : compte connecté sans double authentification confirmée renvoyé
     * vers l'activation du TOTP, sans effet.
     */
    public function test_account_without_confirmed_totp_is_redirected_to_setup_and_nothing_changes(): void
    {
        $user = User::factory()->state(['role' => Role::SuperAdmin])->create();
        $type = OperationType::factory()->create(['name' => 'Usinage', 'color' => OperationColor::Blue]);
        $archived = OperationType::factory()->archived()->create(['name' => 'Pliage']);

        foreach ($this->operationTypeRequests($type, $archived) as [$method, $uri, $data]) {
            $this->actingAs($user)->call($method, $uri, $data)->assertRedirect(route('two-factor.setup'));
        }

        $this->assertDatabaseCount('operation_types', 2);
        $this->assertSame('Usinage', $type->fresh()->name);
        $this->assertTrue($archived->fresh()->isArchived());
        $this->assertDatabaseCount('audit_logs', 0);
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

        $this->post(route('settings.operation-types.store'), ['name' => 'Usinage', 'color' => 'blue'])
            ->assertRedirect(route('settings.operation-types.index'));
        $type = OperationType::query()->where('name', 'Usinage')->firstOrFail();

        $this->get(route('settings.operation-types.edit', $type))->assertOk();
        $this->put(route('settings.operation-types.update', $type), ['name' => 'Montage', 'color' => 'green'])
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

    public function test_settings_entry_is_shown_to_every_role_and_marked_active(): void
    {
        foreach ([Role::SuperAdmin, Role::Admin, Role::User] as $role) {
            $this->actingAs($this->accountWithRole($role))
                ->get(route('dashboard'))
                ->assertOk()
                ->assertSee('href="'.route('settings.operation-types.index').'"', false)
                ->assertSee('Paramétrage');
        }

        $this->get(route('settings.operation-types.index'))
            ->assertSeeInOrder(['aria-current="page"', 'Paramétrage'], false);
    }

    /**
     * @return list<array{string, string, array<string, string>}>
     */
    private function operationTypeRequests(OperationType $type, OperationType $archived): array
    {
        $data = ['name' => 'Modifié', 'color' => 'green'];

        return [
            ['GET', route('settings.operation-types.index'), []],
            ['GET', route('settings.operation-types.create'), []],
            ['GET', route('settings.operation-types.edit', $type), []],
            ['POST', route('settings.operation-types.store'), ['name' => 'Nouveau', 'color' => 'blue']],
            ['PUT', route('settings.operation-types.update', $type), $data],
            ['POST', route('settings.operation-types.restore', $archived), []],
            ['DELETE', route('settings.operation-types.destroy', $type), []],
        ];
    }
}
