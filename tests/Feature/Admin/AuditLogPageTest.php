<?php

namespace Tests\Feature\Admin;

use App\Enums\AuditEvent;
use App\Enums\Role;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ManagesAccounts;
use Tests\TestCase;

/**
 * Consultation du journal (P12, C8, R10).
 */
class AuditLogPageTest extends TestCase
{
    use ManagesAccounts, RefreshDatabase;

    public function test_admin_sees_the_whole_journal_including_super_admin_events(): void
    {
        $superAdmin = $this->accountWithRole(Role::SuperAdmin);
        $admin = $this->accountWithRole(Role::Admin);

        AuditLog::factory()->create([
            'event' => AuditEvent::UserRoleChanged,
            'actor_id' => $superAdmin->id,
            'target_user_id' => $superAdmin->id,
        ]);

        $this->actingAsConfirmed($admin)
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee('Rôle modifié')
            ->assertSee($superAdmin->fullName());
    }

    public function test_journal_is_paginated_from_the_most_recent(): void
    {
        $admin = $this->accountWithRole(Role::Admin);

        AuditLog::factory()->count(50)->create(['event' => AuditEvent::LoginFailed, 'created_at' => now()->subDay()]);
        AuditLog::factory()->create(['event' => AuditEvent::UserReactivated, 'created_at' => now()]);
        AuditLog::factory()->create(['event' => AuditEvent::UserCreated, 'created_at' => now()->subDays(2)]);

        $page = $this->actingAsConfirmed($admin)
            ->get(route('admin.audit-log.index'))
            ->assertOk()
            ->assertSee('Page suivante');

        // Les libellés figurent aussi dans le filtre par type d'événement :
        // seul le tableau est examiné.
        $this->assertStringContainsString('Compte réactivé', $this->tableBody($page->getContent()));
        $this->assertStringNotContainsString('Compte créé', $this->tableBody($page->getContent()));

        $page = $this->actingAsConfirmed($admin)
            ->get(route('admin.audit-log.index', ['page' => 2]))
            ->assertOk();

        $this->assertStringContainsString('Compte créé', $this->tableBody($page->getContent()));
    }

    private function tableBody(string $html): string
    {
        $this->assertSame(1, preg_match('#<tbody>(.*?)</tbody>#s', $html, $matches));

        return $matches[1];
    }
}
