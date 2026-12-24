<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\Concerns\RollsBackMigrations;
use Tests\TestCase;

/**
 * Passage des couleurs de la clé de palette à « #RRGGBB » et retour
 * (ADR 0016), sur la base de test, remise dans son état complet à la fin.
 */
class OperationTypeColorMigrationTest extends TestCase
{
    use RollsBackMigrations;

    private const MIGRATION = '2026_12_24_100000_convert_operation_type_colors_to_hex';

    private const COLORS = [
        'blue' => '#0072B2', 'green' => '#009E73', 'pink' => '#CC79A7', 'sky_blue' => '#56B4E9',
        'yellow' => '#F0E442', 'purple' => '#6A4C93', 'teal' => '#00798C', 'gray' => '#6B7280',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('planification_test', config('database.connections.mysql.database'));
        Artisan::call('migrate');
        DB::table('operation_types')->delete();
    }

    protected function tearDown(): void
    {
        DB::table('operation_types')->delete();
        Artisan::call('migrate');

        parent::tearDown();
    }

    public function test_each_key_becomes_its_exact_color_and_back(): void
    {
        $this->rollBackThrough(self::MIGRATION);

        foreach (array_keys(self::COLORS) as $key) {
            DB::table('operation_types')->insert(['name' => $key, 'color' => $key]);
        }

        Artisan::call('migrate');
        $this->assertEquals(self::COLORS, $this->colors());

        // Une couleur apparue depuis n'a pas de clé : « gray » au retour.
        DB::table('operation_types')->insert(['name' => 'perso', 'color' => '#A1B2C3']);
        $this->rollBackThrough(self::MIGRATION);
        $this->assertEquals([...array_combine(array_keys(self::COLORS), array_keys(self::COLORS)), 'perso' => 'gray'], $this->colors());
    }

    public function test_an_unknown_value_stops_the_migration_before_any_change(): void
    {
        $this->rollBackThrough(self::MIGRATION);
        DB::statement('ALTER TABLE operation_types DROP CHECK operation_types_color_check');
        DB::table('operation_types')->insert([['name' => 'connu', 'color' => 'blue'], ['name' => 'inconnu', 'color' => 'orange']]);

        try {
            Artisan::call('migrate');
            $this->fail('La migration aurait dû être refusée.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('orange', $exception->getMessage());
        }

        $this->assertEquals(['connu' => 'blue', 'inconnu' => 'orange'], $this->colors());
    }

    public function test_an_interrupted_migration_can_be_run_again(): void
    {
        $this->rollBackThrough(self::MIGRATION);
        // Arrêt au milieu : contrainte retirée, une partie des valeurs converties.
        DB::statement('ALTER TABLE operation_types DROP CHECK operation_types_color_check');
        DB::table('operation_types')->insert([['name' => 'converti', 'color' => '#0072B2'], ['name' => 'restant', 'color' => 'green']]);

        Artisan::call('migrate');

        $this->assertEquals(['converti' => '#0072B2', 'restant' => '#009E73'], $this->colors());
    }

    /**
     * @return array<string, string>
     */
    private function colors(): array
    {
        return DB::table('operation_types')->pluck('color', 'name')->all();
    }
}
