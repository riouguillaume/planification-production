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

    /**
     * Les valeurs techniques des métadonnées de l'authentification (motif,
     * portée, origine, rôles, champs modifiés, session prolongée) sont
     * affichées en français ; les valeurs stockées ne changent pas ; une
     * valeur inconnue est affichée telle quelle, échappée.
     */
    public function test_authentication_metadata_values_are_shown_in_french(): void
    {
        $entries = [
            [AuditEvent::LoginFailed, ['reason' => 'password']],
            [AuditEvent::LoginFailed, ['reason' => 'two_factor']],
            [AuditEvent::LoginFailed, ['reason' => 'inactive_account']],
            [AuditEvent::Lockout, ['reason' => 'two_factor_account']],
            [AuditEvent::SessionsClosed, ['scope' => 'all']],
            [AuditEvent::SessionsClosed, ['scope' => 'others']],
            [AuditEvent::UserCreated, ['role' => 'super_admin', 'source' => 'console']],
            [AuditEvent::UserCreated, ['role' => 'admin', 'source' => 'installation']],
            [AuditEvent::UserRoleChanged, ['from' => 'user', 'to' => 'admin']],
            [AuditEvent::UserUpdated, ['fields' => 'last_name,first_name,email']],
            [AuditEvent::LoginSucceeded, ['remembered' => true]],
            [AuditEvent::LoginFailed, ['reason' => '<b>motif_futur</b>']],
        ];

        foreach ($entries as [$event, $metadata]) {
            AuditLog::factory()->create(['event' => $event, 'metadata' => $metadata]);
        }

        $rows = $this->tableBody(
            $this->actingAsConfirmed($this->accountWithRole(Role::Admin))->get(route('admin.audit-log.index'))->assertOk()->getContent()
        );

        foreach ([
            'Motif : mot de passe',
            'Motif : double authentification',
            'Motif : compte inactif',
            'Motif : double authentification (limite par compte)',
            'Portée : toutes les sessions',
            'Portée : autres sessions',
            'Origine : ligne de commande',
            "Origine : page d'installation",
            'Champs modifiés : nom, prénom, adresse e-mail',
            'Session prolongée : oui',
            'Motif : <b>motif_futur</b>',
        ] as $detail) {
            $this->assertStringContainsString(e($detail), $rows);
        }

        foreach (['password', 'two_factor', 'inactive_account', ': all', 'others', 'console', ': installation',
            'super_admin', 'last_name', 'first_name', 'email', '<b>'] as $raw) {
            $this->assertStringNotContainsString($raw, $rows);
        }

        $this->assertDatabaseHas('audit_logs', ['metadata->reason' => 'password']);
    }

    private function tableBody(string $html): string
    {
        $this->assertSame(1, preg_match('#<tbody>(.*?)</tbody>#s', $html, $matches));

        return $matches[1];
    }
}
