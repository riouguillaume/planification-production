<?php

namespace Tests\Feature\Database;

use App\Models\ManufacturingOrder;
use App\Models\Operation;
use App\Models\OperationType;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Schéma des OF et des opérations (conception du lot C, § 2) : unicité du
 * numéro selon la collation (C-15, C-44), suppression en cascade des
 * opérations (C-17), type utilisé protégé (C-42), contraintes CHECK.
 */
class PlanningMigrationsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function duplicateNumbers(): array
    {
        return [
            'casse' => ['OF-12', 'of-12'],
            'espaces de fin' => ['OF-12', 'OF-12  '],
            'espaces de début (retirés par le modèle)' => ['OF-12', '  OF-12'],
            'accents' => ['OF-E1', 'OF-É1'],
        ];
    }

    #[DataProvider('duplicateNumbers')]
    public function test_number_is_unique_ignoring_case_accents_and_surrounding_spaces(string $first, string $second): void
    {
        ManufacturingOrder::factory()->create(['number' => $first]);

        $this->expectException(UniqueConstraintViolationException::class);

        ManufacturingOrder::factory()->create(['number' => $second]);
    }

    /**
     * C-44 : la ponctuation et les espaces intérieurs restent significatifs
     * pour l'unicité.
     */
    public function test_numbers_differing_by_punctuation_can_coexist(): void
    {
        ManufacturingOrder::factory()->create(['number' => 'OF-12']);
        ManufacturingOrder::factory()->create(['number' => 'OF12']);
        ManufacturingOrder::factory()->create(['number' => 'OF 12']);

        $this->assertSame(3, ManufacturingOrder::query()->count());
    }

    public function test_deleting_an_order_deletes_only_its_operations(): void
    {
        $order = ManufacturingOrder::factory()->create();
        $other = ManufacturingOrder::factory()->create();
        Operation::factory()->count(3)->for($order)->create();
        $kept = Operation::factory()->for($other)->create();

        $order->delete();

        $this->assertSame([$kept->id], Operation::query()->pluck('id')->all());
    }

    public function test_a_used_operation_type_cannot_be_deleted(): void
    {
        $operation = Operation::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('operation_types')->where('id', $operation->operation_type_id)->delete();
    }

    public function test_an_unused_operation_type_can_be_deleted(): void
    {
        $type = OperationType::factory()->create();

        DB::table('operation_types')->where('id', $type->id)->delete();

        $this->assertSame(0, OperationType::query()->count());
    }

    /**
     * @return array<string, array{int, int}>
     */
    public static function invalidBounds(): array
    {
        return [
            'fin égale au début' => [10, 10],
            'fin avant le début' => [10, 9],
        ];
    }

    #[DataProvider('invalidBounds')]
    public function test_operation_end_must_follow_its_start(int $start, int $end): void
    {
        $this->expectException(QueryException::class);

        Operation::factory()->between($start, $end)->create();
    }

    public function test_negative_half_days_are_allowed(): void
    {
        $operation = Operation::factory()->between(-30, -2)->create();

        $this->assertSame(-30, $operation->fresh()->start_half_day);
    }

    public function test_version_starts_at_one_and_description_empty_is_null(): void
    {
        $order = ManufacturingOrder::factory()->create(['description' => '   ']);

        $this->assertSame(1, $order->fresh()->version);
        $this->assertNull($order->fresh()->description);
        $this->assertSame(1, Operation::factory()->create()->fresh()->version);
    }
}
