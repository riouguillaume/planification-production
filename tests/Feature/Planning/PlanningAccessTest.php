<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Accès à la frise en consultation (spécification 002, lot C) : C-1
 * (lecture), C-2 (consultation par chaque rôle), C-39 (menu).
 */
class PlanningAccessTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    /**
     * @return list<string>
     */
    private function readRoutes(): array
    {
        return ['planning.index', 'planning.window', 'planning.window.refresh'];
    }

    /**
     * C-1 : visiteur non connecté renvoyé vers la connexion ; en JSON, 401.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        foreach ($this->readRoutes() as $name) {
            $this->get(route($name))->assertRedirect(route('login'));
            $this->getJson(route($name))->assertUnauthorized();
        }
    }

    /**
     * C-1 : compte sans double authentification confirmée renvoyé vers
     * l'activation du TOTP ; en JSON, 403 (pas de page HTML en 200).
     */
    public function test_account_without_confirmed_totp_is_sent_to_setup(): void
    {
        $user = User::factory()->state(['role' => Role::User])->create();

        foreach ($this->readRoutes() as $name) {
            $this->actingAs($user)->get(route($name))->assertRedirect(route('two-factor.setup'));
            $this->actingAs($user)->getJson(route($name))->assertForbidden();
        }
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
     * C-2 (consultation) et C-39 : chaque rôle ouvre la frise depuis
     * l'entrée de menu « Planification », sans confirmation du mot de passe.
     */
    #[DataProvider('roles')]
    public function test_every_role_reads_the_planning(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));

        $this->get(route('settings.operation-types.index'))
            ->assertOk()
            ->assertSee('href="'.route('planning.index').'"', false)
            ->assertSee('Planification</a>', false);

        $this->get(route('planning.index'))->assertOk()->assertSee('id="planning-app"', false);
        $this->getJson(route('planning.window'))->assertOk();
        $this->getJson(route('planning.window.refresh'))->assertOk();
    }

    /**
     * C-39 et C-59 : l'adresse racine renvoie un utilisateur connecté vers
     * la frise, page d'arrivée (LC15).
     */
    public function test_root_redirects_a_connected_user_to_the_planning(): void
    {
        $this->actingAs($this->accountWithRole(Role::User))
            ->get('/')
            ->assertRedirect(route('planning.index'));
    }
}
