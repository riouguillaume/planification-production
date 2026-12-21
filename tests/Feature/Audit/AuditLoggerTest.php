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
        $keys = [
            'password', 'token', 'two_factor_secret', 'recovery_code', 'remember_token',
            'current_password', 'twoFactorSecret', 'recovery_codes', 'two_factor_recovery_codes', 'RecoveryCode',
            'two_factor_code', 'twoFactorCode', 'totp', 'totp_code', 'otp', 'otp_code', 'OTP',
            'auth_code', 'authentication_code', 'backup_codes', 'one_time_code', 'verification_code',
            'security_code', 'login_code', 'confirmation_code', 'mfa_code', '2fa_code', 'pin', 'pin_code',
        ];

        foreach ($keys as $key) {
            try {
                app(AuditLogger::class)->record(AuditEvent::LoginFailed, metadata: [$key => 'x']);
                $this->fail("Clé acceptée à tort : {$key}");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertDatabaseCount('audit_logs', 0);
    }

    /**
     * Seules les clés qui pourraient contenir un secret sont refusées : un
     * champ métier nommé « code » (et ses anciennes et nouvelles valeurs,
     * QA13) reste journalisable.
     */
    public function test_business_code_keys_are_accepted(): void
    {
        $metadata = ['code' => 'OP-10', 'code.old' => 'OP-10', 'code.new' => 'OP-20', 'operation_code' => 'OP-20', 'shipping_code' => 'S1', 'label' => 'Usinage'];

        $log = app(AuditLogger::class)->record(AuditEvent::OperationTypeUpdated, metadata: $metadata)->fresh();

        $this->assertEquals($metadata, $log->metadata);
    }
}
