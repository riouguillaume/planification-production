<?php

namespace Tests\Feature\Planning;

use App\Enums\Role;
use App\Models\AuditLog;
use App\Models\ManufacturingOrder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Client et délai d'un OF, saisie manuelle (spécification 003, lot 1 : R4,
 * R6, R21, critère I-17).
 */
class ManufacturingOrderCustomerDeliveryTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->accountWithRole(Role::User));
    }

    public function test_i17_customer_and_delivery_date_are_created_modified_and_cleared(): void
    {
        $id = $this->postJson(route('planning.orders.store'), ['number' => 'OF-1', 'customer' => '  Client A  ', 'delivery_date' => '2027-01-15'])
            ->assertCreated()
            ->assertJsonPath('manufacturing_order.customer', 'Client A')
            ->assertJsonPath('manufacturing_order.delivery_date', '2027-01-15')
            ->json('manufacturing_order.id');

        $this->putJson(route('planning.orders.update', $id), ['number' => 'OF-1', 'customer' => 'Client B', 'delivery_date' => '2028-02-29', 'version' => 1])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.customer', 'Client B')
            ->assertJsonPath('manufacturing_order.delivery_date', '2028-02-29')
            ->assertJsonPath('manufacturing_order.version', 2);

        $this->putJson(route('planning.orders.update', $id), ['number' => 'OF-1', 'customer' => '', 'delivery_date' => '', 'version' => 2])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.customer', null)
            ->assertJsonPath('manufacturing_order.delivery_date', null);
        $this->assertDatabaseHas('manufacturing_orders', ['id' => $id, 'customer' => null, 'delivery_date' => null]);
    }

    public function test_i17_customer_and_delivery_date_are_optional(): void
    {
        $this->postJson(route('planning.orders.store'), ['number' => 'OF-1'])
            ->assertCreated()
            ->assertJsonPath('manufacturing_order.customer', null)
            ->assertJsonPath('manufacturing_order.delivery_date', null);
    }

    /**
     * Onglet ouvert avant l'ajout des champs : il ne les envoie pas, ils sont
     * conservés.
     */
    public function test_i17_fields_missing_from_the_request_are_kept(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1', 'customer' => 'Client A', 'delivery_date' => '2027-01-15']);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-1', 'description' => 'Corrigée', 'version' => 1])
            ->assertOk()
            ->assertJsonPath('manufacturing_order.description', 'Corrigée')
            ->assertJsonPath('manufacturing_order.customer', 'Client A')
            ->assertJsonPath('manufacturing_order.delivery_date', '2027-01-15');
    }

    public function test_r6_customer_length_and_characters(): void
    {
        $store = fn (string $customer) => $this->postJson(route('planning.orders.store'), ['number' => 'OF-1', 'customer' => $customer]);

        $store(str_repeat('é', 101))->assertJsonValidationErrors(['customer' => 'Le champ client ne doit pas dépasser 100 caractères.']);
        $store("Client\nA")->assertJsonValidationErrors(['customer' => 'Le champ client ne doit contenir que des caractères imprimables, sur une seule ligne.']);
        $this->assertDatabaseCount('manufacturing_orders', 0);
        $store(str_repeat('é', 100))->assertCreated();
    }

    /**
     * @return array<string, array{mixed, string}>
     */
    public static function invalidDates(): array
    {
        return [
            'date impossible' => ['2027-02-31', "Le délai n'est pas une date valide."],
            'format français' => ['15/01/2027', "Le délai n'est pas une date valide."],
            'avec une heure' => ['2027-01-15 10:00:00', "Le délai n'est pas une date valide."],
            'avant 2000' => ['1999-12-31', 'Le délai doit être compris entre 2000 et 2100.'],
            'après 2100' => ['2101-01-01', 'Le délai doit être compris entre 2000 et 2100.'],
            'tableau' => [['2027-01-15'], 'délai'],
        ];
    }

    #[DataProvider('invalidDates')]
    public function test_r4_invalid_delivery_dates_are_refused(mixed $date, string $message): void
    {
        $this->postJson(route('planning.orders.store'), ['number' => 'OF-1', 'delivery_date' => $date])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['delivery_date' => $message]);
        $this->assertDatabaseCount('manufacturing_orders', 0);
    }

    public function test_r4_bounds_are_accepted(): void
    {
        foreach (['2000-01-01', '2100-12-31'] as $i => $date) {
            $this->postJson(route('planning.orders.store'), ['number' => "OF-{$i}", 'delivery_date' => $date])->assertCreated();
        }
    }

    /**
     * G8 : un changement de client par un autre poste refuse l'enregistrement.
     */
    public function test_i17_stale_modification_returns_the_current_customer_and_date(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1', 'description' => null]);
        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-1', 'customer' => 'Client A', 'delivery_date' => '2027-01-15', 'version' => 1])->assertOk();

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-1', 'customer' => 'Client B', 'version' => 1])
            ->assertConflict()
            ->assertJsonPath('manufacturing_order.customer', 'Client A')
            ->assertJsonPath('manufacturing_order.delivery_date', '2027-01-15');
        $this->assertSame('Client A', $order->fresh()->customer);
    }

    /**
     * Journal : valeurs avant et après, en français ; rien sans changement.
     */
    public function test_i17_changes_are_journaled_and_displayed_in_french(): void
    {
        $order = ManufacturingOrder::factory()->create(['number' => 'OF-1', 'description' => null, 'customer' => 'Client A', 'delivery_date' => '2027-01-15']);
        $data = ['number' => 'OF-1', 'customer' => 'Client A', 'delivery_date' => '2027-01-15'];

        $this->putJson(route('planning.orders.update', $order), [...$data, 'version' => 1])->assertOk()->assertJsonPath('manufacturing_order.version', 1);
        $this->assertDatabaseCount('audit_logs', 0);

        $this->putJson(route('planning.orders.update', $order), ['number' => 'OF-1', 'customer' => 'Client B', 'delivery_date' => '2027-02-01', 'version' => 1])->assertOk();
        $this->assertEquals([
            'id' => $order->id, 'label' => 'OF-1',
            'customer.old' => 'Client A', 'customer.new' => 'Client B',
            'delivery_date.old' => '2027-01-15', 'delivery_date.new' => '2027-02-01',
        ], AuditLog::query()->sole()->metadata);

        $this->actingAsConfirmed($this->accountWithRole(Role::Admin))
            ->get(route('admin.audit-log.index'))
            ->assertSee('Client : Client A → Client B')
            ->assertSee('Délai : 15/01/2027 → 01/02/2027');
    }
}
