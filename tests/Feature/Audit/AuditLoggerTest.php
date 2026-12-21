<?php

namespace Tests\Feature\Audit;

use App\Enums\AuditEvent;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AuditLoggerTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_entry_is_written_with_actor_target_and_metadata(): void
    {
        $actor = User::factory()->admin()->create();
        $target = User::factory()->create();

        $log = app(AuditLogger::class)->record(AuditEvent::UserRoleChanged, $actor, $target, ['from' => 'user', 'to' => 'admin'])->fresh();

        $this->assertSame(AuditEvent::UserRoleChanged, $log->event);
        $this->assertSame($actor->id, $log->actor_id);
        $this->assertSame($target->id, $log->target_user_id);
        $this->assertEquals(['from' => 'user', 'to' => 'admin'], $log->metadata);
    }

    public function test_metadata_keys_that_could_hold_a_secret_are_refused(): void
    {
        foreach (['password', 'token', 'two_factor_secret', 'recovery_code', 'remember_token'] as $key) {
            try {
                app(AuditLogger::class)->record(AuditEvent::LoginFailed, metadata: [$key => 'x']);
                $this->fail("Clé acceptée à tort : {$key}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertDatabaseCount('audit_logs', 0);
    }
}
