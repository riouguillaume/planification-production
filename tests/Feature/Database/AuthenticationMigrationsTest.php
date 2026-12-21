<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\RollsBackMigrations;
use Tests\TestCase;

/**
 * Les migrations de l'authentification sont réversibles.
 * S'exécute sur la base de test (phpunit.xml force DB_DATABASE=planification_test).
 * La base est remise dans son état complet à la fin, même en cas d'échec.
 */
class AuthenticationMigrationsTest extends TestCase
{
    use RollsBackMigrations;

    /**
     * Première migration de l'authentification (lot 1).
     */
    private const FIRST_MIGRATION = '2026_12_21_100000_adapt_users_table_for_authentication';

    public function test_migrations_can_be_rolled_back_and_replayed(): void
    {
        $this->assertSame('planification_test', config('database.connections.mysql.database'));

        Artisan::call('migrate:fresh');

        try {
            $this->assertRollbackAndReplay();
        } finally {
            Artisan::call('migrate');
        }
    }

    private function assertRollbackAndReplay(): void
    {
        $this->assertTrue(Schema::hasColumns('users', [
            'last_name', 'first_name', 'role', 'activated_at', 'deactivated_at', 'deactivated_by',
            'anonymized_at', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at',
            'remember_token_issued_at',
        ]));
        $this->assertFalse(Schema::hasColumn('users', 'name'));
        $this->assertFalse(Schema::hasColumn('users', 'email_verified_at'));
        $this->assertTrue(Schema::hasTable('account_activation_tokens'));
        $this->assertTrue(Schema::hasTable('audit_logs'));

        // Retour arrière jusqu'à la première migration de l'authentification,
        // les migrations postérieures (quel que soit leur nombre) comprises.
        $this->rollBackThrough(self::FIRST_MIGRATION);

        $this->assertTrue(Schema::hasColumns('users', ['name', 'email_verified_at', 'password']));
        $this->assertFalse(Schema::hasColumn('users', 'role'));
        $this->assertFalse(Schema::hasColumn('users', 'remember_token_issued_at'));
        $this->assertFalse(Schema::hasTable('account_activation_tokens'));
        $this->assertFalse(Schema::hasTable('audit_logs'));

        Artisan::call('migrate');

        $this->assertTrue(Schema::hasColumn('users', 'role'));
        $this->assertTrue(Schema::hasColumn('users', 'remember_token_issued_at'));
        $this->assertTrue(Schema::hasTable('audit_logs'));
    }
}
