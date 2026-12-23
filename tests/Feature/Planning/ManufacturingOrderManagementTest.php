<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\User;
use App\Rules\UniqueManufacturingOrderNumber;
use App\Support\HalfDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Gestion des OF depuis la frise (spécification 002, lot C ; contrat de la
 * conception, § 3.3) : C-2, C-13 à C-19.
 */
class ManufacturingOrderManagementTest extends TestCase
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
     * C-2 : chaque rôle crée, modifie, termine, rouvre et supprime un OF.
     */
    #[DataProvider('roles')]
    public function test_c2_every_role_manages_manufacturing_orders(Role $role): void
    {
        $this->actingAs($this->accountWithRole($role));

        $id = $this->postJson(route('planning.orders.store'), ['number' => 'OF-1', 'description' => 'Bride'])
            ->assertCreated()
            ->json('manufacturing_order.id');

        $this->putJson(route('planning.orders.update', $id), ['number' => 'OF-1', 'description' => 'Bride inox', 'version' => 1])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.version', 2);
        $this->postJson(route('planning.orders.complete', $id), ['version' => 2])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.completed', true);
        $this->deleteJson(route('planning.orders.reopen', $id), ['version' => 3])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.completed', false);
        $this->deleteJson(route('planning.orders.destroy', $id), ['version' => 4])
            ->assertOk()
            ->assertExactJson(['deleted_operations' => 0]);

        $this->assertDatabaseCount('manufacturing_orders', 0);
    }

    // ------------------------------------------------------------------
    // Création (C-13, C-14, C-15)
    // ------------------------------------------------------------------

    /**
     * C-13 : création en fin de liste, réponse 201 au format du contrat.
     */
    public function test_c13_creation_returns_the_order_at_the_end_of_the_list(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF-2', 'position' => 1024]);
        ManufacturingOrder::factory()->create(['number' => 'OF-9', 'position' => 5 * 1024]);

        $response = $this->postJson(route('planning.orders.store'), ['number' => 'OF-1', 'description' => 'Bride DN150 inox'])
            ->assertCreated();

        $order = ManufacturingOrder::query()->where('number', 'OF-1')->sole();
        $response->assertExactJson(['manufacturing_order' => [
            'id' => $order->id,
            'number' => 'OF-1',
            'description' => 'Bride DN150 inox',
            'customer' => null,
            'delivery_date' => null,
            'completed' => false,
            'position' => 6 * 1024,
            'version' => 1,
            'operations_count' => 0,
        ]]);

        // « OF-1 » vient avant « OF-2 » par numéro, mais va en fin de liste.
        $this->assertSame(['OF-2', 'OF-9', 'OF-1'], ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all());
    }

    public function test_c13_first_order_gets_the_first_position_and_description_is_optional(): void
    {
        $this->postJson(route('planning.orders.store'), ['number' => 'OF-1'])
            ->assertCreated()
            ->assertJsonPath('manufacturing_order.position', ManufacturingOrder::POSITION_STEP)
            ->assertJsonPath('manufacturing_order.description', null);
    }

    /**
     * C-14 : longueurs, retrait des espaces, description vide.
     */
    public function test_c14_number_and_description_lengths(): void
    {
        $this->postJson(route('planning.orders.store'), ['number' => '', 'description' => 'x'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['number' => 'Le champ numéro est obligatoire.']);
        $this->postJson(route('planning.orders.store'), ['number' => '   '])
            ->assertJsonValidationErrors('number');
        $this->postJson(route('planning.orders.store'), ['number' => str_repeat('A', 51)])
            ->assertJsonValidationErrors(['number' => 'Le champ numéro ne doit pas dépasser 50 caractères.']);
        $this->postJson(route('planning.orders.store'), ['number' => 'OF-1', 'description' => str_repeat('é', 256)])
            ->assertJsonValidationErrors(['description' => 'Le champ description ne doit pas dépasser 255 caractères.']);
        $this->assertDatabaseCount('manufacturing_orders', 0);

        $this->postJson(route('planning.orders.store'), ['number' => '  '.str_repeat('A', 50).'  ', 'description' => '  '.str_repeat('é', 255).'  '])
            ->assertCreated()
            ->assertJsonPath('manufacturing_order.number', str_repeat('A', 50))
            ->assertJsonPath('manufacturing_order.description', str_repeat('é', 255));
        $this->postJson(route('planning.orders.store'), ['number' => 'OF-2', 'description' => '   '])
            ->assertCreated()
            ->assertJsonPath('manufacturing_order.description', null);
        $this->assertNull(ManufacturingOrder::query()->where('number', 'OF-2')->value('description'));
    }

    /**
     * C-14 : retour à la ligne et caractères de contrôle refusés.
     */
    public function test_c14_number_and_description_must_be_printable_on_a_single_line(): void
    {
        foreach (["OF\n1", "OF\t1", "OF\u{200B}1"] as $value) {
            $this->postJson(route('planning.orders.store'), ['number' => $value])
                ->assertJsonValidationErrors(['number' => 'Le champ numéro ne doit contenir que des caractères imprimables, sur une seule ligne.']);
            $this->postJson(route('planning.orders.store'), ['number' => 'OF-1', 'description' => $value])
                ->assertJsonValidationErrors(['description' => 'Le champ description ne doit contenir que des caractères imprimables, sur une seule ligne.']);
        }

        $this->assertDatabaseCount('manufacturing_orders', 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function duplicateNumbers(): array
    {
        return [
            'casse' => ['of-12'],
            'espaces de bord' => ['  OF-12  '],
            'accents' => ['ÔF-12'],
        ];
    }

    /**
     * C-15 : doublon à la création, face à un OF non terminé ou terminé.
     */
    #[DataProvider('duplicateNumbers')]
    public function test_c15_creation_refuses_a_duplicate_number(string $number): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF-12']);
        ManufacturingOrder::factory()->completed()->create(['number' => 'OF-13']);

        $this->postJson(route('planning.orders.store'), ['number' => $number])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['number' => UniqueManufacturingOrderNumber::MESSAGE]);
        $this->postJson(route('planning.orders.store'), ['number' => str_replace('12', '13', $number)])
            ->assertJsonValidationErrors(['number' => UniqueManufacturingOrderNumber::MESSAGE]);

        $this->assertDatabaseCount('manufacturing_orders', 2);
    }

    public function test_c15_accented_variant_is_a_duplicate_and_punctuation_is_significant(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF-É1']);

        $this->postJson(route('planning.orders.store'), ['number' => 'OF-E1'])
            ->assertJsonValidationErrors(['number' => UniqueManufacturingOrderNumber::MESSAGE]);

        // C-44 : la normalisation de la recherche ne change pas l'unicité.
        ManufacturingOrder::factory()->create(['number' => 'OF-12']);
        $this->postJson(route('planning.orders.store'), ['number' => 'OF12'])->assertCreated();
    }

    /**
     * C-15 : doublon à la modification ; un OF garde son propre numéro.
     */
    public function test_c15_modification_refuses_the_number_of_another_order(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);
        ManufacturingOrder::factory()->completed()->create(['number' => 'OF-12']);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'of-12 ', 'version' => 1])
            ->assertJsonValidationErrors(['number' => UniqueManufacturingOrderNumber::MESSAGE]);
        $this->assertSame('OF-1', $order->fresh()->number);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-1', 'description' => 'Bride', 'version' => 1])
            ->assertOk();
    }

    public function test_version_is_required_to_modify(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1']);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-2'])
            ->assertJsonValidationErrors(['version' => 'Le champ version est obligatoire.']);
        $this->postJson(route('planning.orders.complete', $order), ['version' => 'abc'])
            ->assertJsonValidationErrors('version');
        $this->deleteJson(route('planning.orders.destroy', $order), [])
            ->assertJsonValidationErrors('version');

        $this->assertModelExists($order);
        $this->assertSame('OF-1', $order->fresh()->number);
    }

    // ------------------------------------------------------------------
    // Modification (C-16)
    // ------------------------------------------------------------------

    /**
     * C-16 : un numéro changé au sens de G6 envoie l'OF en fin de liste.
     */
    public function test_c16_a_new_number_moves_the_order_to_the_end_of_the_list(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-12', 'description' => 'Bride', 'position' => 1024]);
        ManufacturingOrder::factory()->create(['number' => 'OF-20', 'position' => 2048]);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-13', 'description' => 'Bride', 'version' => 1])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.number', 'OF-13')
            ->assertJsonPath('manufacturing_order.position', 3072)
            ->assertJsonPath('manufacturing_order.version', 2);

        $this->assertSame(['OF-20', 'OF-13'], ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all());
    }

    /**
     * C-16, LC10 : casse, espaces de bord ou description seule : l'OF garde
     * sa place ; la modification est enregistrée.
     */
    public function test_c16_same_number_in_the_g6_sense_or_description_only_keeps_the_place(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'of-12', 'description' => 'Bride', 'position' => 1024]);
        ManufacturingOrder::factory()->create(['number' => 'OF-20', 'position' => 2048]);

        $this->putJson(route('planning.orders.update', $order), ['number' => ' OF-12 ', 'description' => 'Bride', 'version' => 1])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.number', 'OF-12')
            ->assertJsonPath('manufacturing_order.position', 1024)
            ->assertJsonPath('manufacturing_order.version', 2);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-12', 'description' => 'Bride inox', 'version' => 2])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.description', 'Bride inox')
            ->assertJsonPath('manufacturing_order.position', 1024)
            ->assertJsonPath('manufacturing_order.version', 3);

        $this->assertSame(['OF-12', 'OF-20'], ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all());
    }

    /**
     * Enregistrement sans changement : succès, version inchangée.
     */
    public function test_saving_without_change_keeps_the_version(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-12', 'description' => null]);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-12 ', 'description' => '', 'version' => 1])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.version', 1);
    }

    // ------------------------------------------------------------------
    // Suppression (C-17)
    // ------------------------------------------------------------------

    /**
     * C-17 : la suppression emporte toutes les opérations de l'OF, et
     * seulement elles ; la réponse donne leur nombre.
     */
    public function test_c17_deletion_removes_the_order_and_only_its_operations(): void
    {
        $order = ManufacturingOrder::factory()->create();
        Operation::factory()->count(5)->for($order)->create();
        $other = ManufacturingOrder::factory()->create();
        $kept = Operation::factory()->count(2)->for($other)->create();

        $this->deleteJson(route('planning.orders.destroy', $order), ['version' => 1])
            ->assertOk()
            ->assertExactJson(['deleted_operations' => 5]);

        $this->assertModelMissing($order);
        $this->assertDatabaseCount('operations', 2);
        $kept->each(fn (Operation $operation) => $this->assertModelExists($operation));
    }

    /**
     * QC18 : un OF terminé se modifie et se supprime sans être rouvert.
     */
    public function test_c18_a_completed_order_is_modified_and_deleted_without_reopening(): void
    {
        $order = ManufacturingOrder::factory()->completed()->create(['number' => 'OF-7']);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-7', 'description' => 'Carter', 'version' => 1])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.completed', true)
            ->assertJsonPath('manufacturing_order.description', 'Carter');

        $this->deleteJson(route('planning.orders.destroy', $order), ['version' => 2])->assertOk();
        $this->assertModelMissing($order);
    }

    // ------------------------------------------------------------------
    // Terminer, rouvrir (C-18, C-19)
    // ------------------------------------------------------------------

    /**
     * C-18, C-19 : terminé avec des opérations futures, sans confirmation ;
     * masqué de la fenêtre puis rouvert ; place et opérations conservées.
     */
    public function test_c18_c19_completion_and_reopening_keep_place_and_operations(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF-1', 'position' => 1024]);
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-2', 'position' => 2048]);
        ManufacturingOrder::factory()->create(['number' => 'OF-3', 'position' => 3072]);
        $future = Operation::factory()->for($order)->between(HalfDay::today(), HalfDay::today() + 2)->create();

        $this->postJson(route('planning.orders.complete', $order), ['version' => 1])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.completed', true)
            ->assertJsonPath('manufacturing_order.position', 2048)
            ->assertJsonPath('manufacturing_order.version', 2)
            ->assertJsonPath('manufacturing_order.operations_count', 1);

        $this->assertNotContains($future->id, array_column($this->getJson(route('planning.window'))->json('operations'), 'id'));
        $this->assertContains($future->id, array_column($this->getJson(route('planning.window', ['completed' => 1]))->json('operations'), 'id'));

        $this->deleteJson(route('planning.orders.reopen', $order), ['version' => 2])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.completed', false)
            ->assertJsonPath('manufacturing_order.position', 2048)
            ->assertJsonPath('manufacturing_order.version', 3);

        $this->assertContains($future->id, array_column($this->getJson(route('planning.window'))->json('operations'), 'id'));
        $this->assertSame(['OF-1', 'OF-2', 'OF-3'], ManufacturingOrder::query()->inDisplayOrder()->pluck('number')->all());
    }

    public function test_completing_a_completed_order_or_reopening_an_open_one_changes_nothing(): void
    {
        $completed = ManufacturingOrder::factory()->completed()->create();
        $open = ManufacturingOrder::factory()->create();

        $this->postJson(route('planning.orders.complete', $completed), ['version' => 1])
            ->assertOk()->assertJsonPath('manufacturing_order.version', 1);
        $this->deleteJson(route('planning.orders.reopen', $open), ['version' => 1])
            ->assertOk()->assertJsonPath('manufacturing_order.version', 1);

        $this->assertDatabaseCount('audit_logs', 0);
    }
}
