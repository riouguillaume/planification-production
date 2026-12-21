<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\RollsBackMigrations;
use Tests\TestCase;

/**
 * Les migrations du paramétrage de la planification (spécification 002,
 * lot A) sont réversibles. S'exécute sur la base de test (phpunit.xml force
 * DB_DATABASE=planification_test). La base est remise dans son état
 * complet à la fin, même en cas d'échec.
 */
class SettingsMigrationsTest extends TestCase
{
    use RollsBackMigrations;

    /**
     * Première migration du lot A.
     */
    private const FIRST_MIGRATION = '2026_12_21_110000_create_operation_types_table';

    /**
     * Tables créées par le lot A.
     */
    private const TABLES = ['machines', 'people', 'operation_types'];

    public function test_migrations_can_be_rolled_back_and_replayed(): void
    {
        $this->assertSame('planification_test', config('database.connections.mysql.database'));

        Artisan::call('migrate');

        try {
            $this->assertRollbackAndReplay();
        } finally {
            Artisan::call('migrate');
        }
    }

    private function assertRollbackAndReplay(): void
    {
        $this->assertTrue(Schema::hasColumns('operation_types', ['id', 'name', 'color', 'archived_at', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('people', ['id', 'last_name', 'first_name', 'created_at', 'updated_at']));
        $this->assertTrue(Schema::hasColumns('machines', ['id', 'name', 'description', 'created_at', 'updated_at']));

        // Retour arrière jusqu'à la première migration du lot A, les
        // migrations postérieures (quel que soit leur nombre) comprises.
        $this->rollBackThrough(self::FIRST_MIGRATION);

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
