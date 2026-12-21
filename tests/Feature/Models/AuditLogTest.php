<?php

namespace Tests\Feature\Models;

use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_entry_is_recorded_with_its_relations(): void
    {
        $actor = User::factory()->admin()->create();
        $target = User::factory()->create();

        $log = AuditLog::create([
            'event' => AuditEvent::UserRoleChanged,
            'actor_id' => $actor->id,
            'target_user_id' => $target->id,
            'ip_address' => '2001:db8::1',
            'metadata' => ['from' => 'user', 'to' => 'admin'],
        ])->fresh();

        $this->assertSame(AuditEvent::UserRoleChanged, $log->event);
        $this->assertEquals(['from' => 'user', 'to' => 'admin'], $log->metadata);
        $this->assertNotNull($log->created_at);
        $this->assertTrue($log->actor->is($actor));
        $this->assertTrue($log->targetUser->is($target));
    }

    public function test_an_entry_cannot_be_modified(): void
    {
        $log = AuditLog::factory()->create();

        $this->expectException(LogicException::class);

        $log->update(['event' => AuditEvent::LoginFailed]);
    }

    public function test_journal_has_no_email_nor_updated_at_column(): void
    {
        $this->assertFalse(Schema::hasColumn('audit_logs', 'email'));
        $this->assertFalse(Schema::hasColumn('audit_logs', 'updated_at'));
    }
}
