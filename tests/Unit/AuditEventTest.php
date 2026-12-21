<?php

namespace Tests\Unit;

use App\Enums\AuditEvent;
use PHPUnit\Framework\TestCase;

class AuditEventTest extends TestCase
{
    public function test_p10_events_exist(): void
    {
        foreach ([
            'auth.login_succeeded',
            'auth.login_failed',
            'two_factor.enabled',
            'two_factor.reset',
            'user.created',
            'user.deactivated',
            'user.role_changed',
        ] as $code) {
            $this->assertNotNull(AuditEvent::tryFrom($code), $code);
        }
    }

    public function test_codes_fit_the_column_and_every_event_has_a_label(): void
    {
        foreach (AuditEvent::cases() as $event) {
            $this->assertLessThanOrEqual(64, strlen($event->value));
            $this->assertNotSame('', $event->label());
        }
    }
}
