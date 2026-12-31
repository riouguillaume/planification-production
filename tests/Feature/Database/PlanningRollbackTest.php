<?php

namespace Tests\Feature\Database;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\RollsBackMigrations;
use Tests\TestCase;

/**
 * Les migrations du lot C (OF et opérations) et du lot E (affectations)
 * sont réversibles. S'exécute
 * sur la base de test (phpunit.xml force DB_DATABASE=planification_test) ;
 * la base est remise dans son état complet à la fin, même en cas d'échec.
 */
class PlanningRollbackTest extends TestCase
{
    use RollsBackMigrations;

    private const FIRST_MIGRATION = '2026_12_21_120000_create_manufacturing_orders_table';

    private const COMMENT_MIGRATION = '2026_12_22_110000_add_comment_to_operations_table';

    private const CUSTOMER_MIGRATION = '2026_12_22_100000_add_customer_and_delivery_date_to_manufacturing_orders_table';

    private const LINK_MIGRATION = '2026_12_23_100000_add_user_id_to_people_table';

    private const HR_MIGRATION = '2026_12_30_100000_create_hr_tables';

    public function test_migrations_can_be_rolled_back_and_replayed(): void
    {
        $this->assertSame('planification_test', config('database.connections.mysql.database'));

        Artisan::call('migrate');

        try {
            $this->assertTrue(Schema::hasColumns('manufacturing_orders', ['id', 'number', 'description', 'customer', 'delivery_date', 'completed_at', 'position', 'version', 'created_at', 'updated_at']));
            $this->assertTrue(Schema::hasColumns('operations', ['id', 'manufacturing_order_id', 'operation_type_id', 'start_half_day', 'end_half_day', 'comment', 'version', 'created_at', 'updated_at']));
            $this->assertTrue(Schema::hasColumns('operation_person', ['operation_id', 'person_id']));
            $this->assertTrue(Schema::hasColumns('machine_operation', ['machine_id', 'operation_id']));

            // Entrées RH (ADR 0018) : seules leurs deux tables disparaissent.
            $this->assertTrue(Schema::hasColumns('hr_categories', ['id', 'name', 'color', 'archived_at', 'created_at', 'updated_at']));
            $this->assertTrue(Schema::hasColumns('hr_entries', ['id', 'person_id', 'hr_category_id', 'start_half_day', 'end_half_day', 'version', 'created_at', 'updated_at']));
            $this->rollBackThrough(self::HR_MIGRATION);
            $this->assertFalse(Schema::hasTable('hr_entries'));
            $this->assertFalse(Schema::hasTable('hr_categories'));
            $this->assertTrue(Schema::hasColumn('people', 'user_id'));

            // Lien vers le compte (ADR 0014) : seule sa colonne disparaît.
            $this->assertTrue(Schema::hasColumn('people', 'user_id'));
            $this->rollBackThrough(self::LINK_MIGRATION);
            $this->assertFalse(Schema::hasColumn('people', 'user_id'));
            $this->assertTrue(Schema::hasColumn('people', 'last_name'));

            // Commentaire (LG1) : seule sa colonne disparaît.
            $this->rollBackThrough(self::COMMENT_MIGRATION);
            $this->assertFalse(Schema::hasColumn('operations', 'comment'));
            $this->assertTrue(Schema::hasColumn('operations', 'end_half_day'));
            $this->assertTrue(Schema::hasColumn('manufacturing_orders', 'customer'));

            // Client et délai (003, lot 1) : seules leurs colonnes disparaissent.
            $this->rollBackThrough(self::CUSTOMER_MIGRATION);
            $this->assertFalse(Schema::hasColumn('manufacturing_orders', 'customer'));
            $this->assertFalse(Schema::hasColumn('manufacturing_orders', 'delivery_date'));
            $this->assertTrue(Schema::hasColumn('manufacturing_orders', 'description'));

            $this->rollBackThrough(self::FIRST_MIGRATION);

            $this->assertFalse(Schema::hasTable('machine_operation'));
            $this->assertFalse(Schema::hasTable('operation_person'));
            $this->assertFalse(Schema::hasTable('operations'));
            $this->assertFalse(Schema::hasTable('manufacturing_orders'));
            $this->assertTrue(Schema::hasTable('operation_types'));

            Artisan::call('migrate');

            $this->assertTrue(Schema::hasTable('manufacturing_orders'));
            $this->assertTrue(Schema::hasTable('operations'));
            $this->assertTrue(Schema::hasTable('operation_person'));
            $this->assertTrue(Schema::hasTable('machine_operation'));
            $this->assertTrue(Schema::hasTable('hr_entries'));
        } finally {
            Artisan::call('migrate');
        }
    }
}
