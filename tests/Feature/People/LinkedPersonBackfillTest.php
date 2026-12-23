<?php

namespace Tests\Feature\People;

use App\Models\Person;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Reprise des comptes existants (ADR 0014, RH-10).
 */
class LinkedPersonBackfillTest extends TestCase
{
    use RefreshDatabase;

    public function test_rh10_backfill_creates_the_missing_people_once(): void
    {
        $admin = User::factory()->admin()->create(['last_name' => 'Durand', 'first_name' => 'Zoé']);
        $user = User::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);
        $deactivated = User::factory()->deactivated()->create();
        $alreadyLinked = User::factory()->create();
        $superAdmin = User::factory()->superAdmin()->create();
        $anonymized = User::factory()->deactivated()->create(['anonymized_at' => now()]);
        $existing = Person::factory()->linkedTo($alreadyLinked)->create();
        $homonym = Person::factory()->create(['last_name' => 'Martin', 'first_name' => 'Claire']);

        $this->backfill();

        $this->assertSame('Durand Zoé', $admin->person->fullName());
        $this->assertSame('Martin Claire', $user->person->fullName());
        $this->assertNotNull($user->person->created_at);
        $this->assertTrue($user->person->isActive());
        $this->assertFalse($deactivated->person->isActive());
        $this->assertSame($existing->id, $alreadyLinked->person->id);
        $this->assertNull($superAdmin->person);
        $this->assertNull($anonymized->person);
        $this->assertNull($homonym->fresh()->user_id);
        $this->assertDatabaseCount('people', 5);

        $before = DB::table('people')->orderBy('id')->get();
        $this->backfill();
        $this->assertEquals($before, DB::table('people')->orderBy('id')->get());
    }

    public function test_rh10_rolling_back_the_backfill_deletes_nobody(): void
    {
        User::factory()->create();
        $this->backfill();

        $this->migration()->down();

        $this->assertDatabaseCount('people', 1);
    }

    private function backfill(): void
    {
        $this->migration()->up();
    }

    private function migration(): object
    {
        return require database_path('migrations/2026_12_23_100001_create_people_for_existing_accounts.php');
    }
}
