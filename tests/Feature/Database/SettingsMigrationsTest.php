<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Les migrations du paramétrage de la planification (spécification 002,
 * lot A) sont réversibles. S'exécute sur la base de test (phpunit.xml force
 * DB_DATABASE=planification_test).
 */
class SettingsMigrationsTest extends TestCase
{
    /**
     * Tables créées par le lot A, de la plus récente à la plus ancienne.
     */
    private const TABLES = ['machines', 'people', 'operation_types'];

    public function test_migrations_can_be_rolled_back_and_replayed(): void
    {
        $this->assertSame('planification_test', config('database.connections.mysql.database'));

        Artisan::call('migrate');

        $this->assertTrue(Schema::hasColumns('operation_types', ['id', 'name', 'color', 'archived_at', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('people', ['id', 'last_name', 'first_name', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('machines', ['id', 'name', 'description', 'created_at', 'updated_at']));

        Artisan::call('migrate:rollback', ['--step' => count(self::TABLES)]);

        foreach (self::TABLES as $table) {
            $this->assertFalse(Schema::hasTable($table), $table);
        }
        $this->assertTrue(Schema::hasTable('audit_logs'));

        Artisan::call('migrate');

        foreach (self::TABLES as $table) {
            $this->assertTrue(Schema::hasTable($table), $table);
        }
    }
}
