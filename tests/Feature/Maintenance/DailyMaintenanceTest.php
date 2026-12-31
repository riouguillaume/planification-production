<?php

namespace Tests\Feature\Maintenance;

use App\Actions\Accounts\AnonymizeAccount;
use App\Actions\Accounts\AnonymizeDeactivatedAccounts;
use App\Enums\AuditEvent;
use App\Models\AuditLog;
use App\Models\HrEntry;
use App\Models\Person;
use App\Models\User;
use App\Support\HalfDay;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

/**
 * Tâche quotidienne (ADR 0006) : purge du journal (critère 21, C8),
 * anonymisation des comptes désactivés (Q3), jetons expirés.
 */
class DailyMaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_journal_entries_older_than_12_months_are_purged_and_recent_ones_kept(): void
    {
        $old = AuditLog::factory()->create(['created_at' => now()->subMonths(12)->subDay()]);
        $veryOld = AuditLog::factory()->create(['created_at' => now()->subYears(3)]);
        $recent = AuditLog::factory()->create(['created_at' => now()->subMonths(12)->addDay()]);
        $today = AuditLog::factory()->create();

        $this->artisan('app:daily-maintenance')->assertSuccessful();

        $this->assertModelMissing($old);
        $this->assertModelMissing($veryOld);
        $this->assertModelExists($recent);
        $this->assertModelExists($today);
    }

    public function test_accounts_deactivated_more_than_12_months_ago_are_anonymized(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $toAnonymize = User::factory()->withTwoFactor()->create([
            'last_name' => 'Dupont',
            'first_name' => 'Jean',
            'email' => 'jean.dupont@damsteel.fr',
            'deactivated_at' => now()->subMonths(12)->subDay(),
            'deactivated_by' => $admin->id,
        ]);
        $recentlyDeactivated = User::factory()->create([
            'last_name' => 'Martin',
            'deactivated_at' => now()->subMonths(12)->addDay(),
        ]);
        $active = User::factory()->create(['last_name' => 'Durand']);
        $log = AuditLog::factory()->create(['event' => AuditEvent::UserDeactivated, 'target_user_id' => $toAnonymize->id]);
        DB::table('password_reset_tokens')->insert([
            'email' => 'jean.dupont@damsteel.fr', 'token' => 'empreinte', 'created_at' => now(),
        ]);

        $this->artisan('app:daily-maintenance')->assertSuccessful();

        $toAnonymize->refresh();
        $this->assertSame(AnonymizeAccount::LAST_NAME, $toAnonymize->last_name);
        $this->assertSame(AnonymizeAccount::FIRST_NAME, $toAnonymize->first_name);
        $this->assertSame('compte-'.$toAnonymize->id.'@anonymise.invalid', $toAnonymize->email);
        $this->assertNotNull($toAnonymize->anonymized_at);
        $this->assertNull($toAnonymize->password);
        $this->assertNull($toAnonymize->two_factor_secret);
        // L'identifiant et les liens sont conservés.
        $this->assertSame($admin->id, $toAnonymize->deactivated_by);
        $this->assertSame($toAnonymize->id, $log->fresh()->target_user_id);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'jean.dupont@damsteel.fr']);
        $this->assertDatabaseMissing('users', ['email' => 'jean.dupont@damsteel.fr']);

        $this->assertSame('Martin', $recentlyDeactivated->fresh()->last_name);
        $this->assertNull($recentlyDeactivated->fresh()->anonymized_at);
        $this->assertSame('Durand', $active->fresh()->last_name);
        $this->assertNull($active->fresh()->anonymized_at);
    }

    /**
     * HR-9 (RH-M2) : l'anonymisation automatique supprime aussi les entrées RH,
     * pas une simple désactivation.
     */
    public function test_hr9_automatic_anonymization_deletes_hr_entries(): void
    {
        $expired = User::factory()->create(['deactivated_at' => now()->subMonths(12)->subDay()]);
        $recent = User::factory()->create(['deactivated_at' => now()->subMonths(12)->addDay()]);
        $deleted = HrEntry::factory()->for(Person::factory()->linkedTo($expired))->create();
        $kept = HrEntry::factory()->for(Person::factory()->linkedTo($recent))->create();

        $this->artisan('app:daily-maintenance')->assertSuccessful();

        $this->assertTrue($expired->fresh()->isAnonymized());
        $this->assertModelMissing($deleted);
        $this->assertModelExists($kept);
    }

    /**
     * RH-M1 : la purge des entrées RH n'est pas activée tant que la durée de
     * conservation n'est pas validée.
     */
    public function test_hr_entries_purge_is_not_part_of_the_daily_maintenance(): void
    {
        $end = HalfDay::fromDate(now()->subYears(10));
        $old = HrEntry::factory()->between($end - 2, $end)->create();

        $this->artisan('app:daily-maintenance')->assertSuccessful();

        $this->assertModelExists($old);
        $this->assertSame([], app(Schedule::class)->events());
    }

    public function test_anonymization_is_idempotent(): void
    {
        $user = User::factory()->create(['deactivated_at' => now()->subYears(2)]);

        $this->assertSame(1, app(AnonymizeDeactivatedAccounts::class)());
        $anonymizedAt = $user->fresh()->anonymized_at;

        $this->travel(1)->days();

        $this->assertSame(0, app(AnonymizeDeactivatedAccounts::class)());
        $this->assertEquals($anonymizedAt, $user->fresh()->anonymized_at);
    }

    /**
     * Compte réactivé (Q8) entre la sélection et l'anonymisation : relu sous
     * verrou, il n'est pas anonymisé.
     */
    public function test_account_reactivated_after_selection_is_not_anonymized(): void
    {
        $user = User::factory()->create(['last_name' => 'Dupont', 'deactivated_at' => now()->subYears(2)]);

        $reactivated = false;
        User::retrieved(function (User $retrieved) use ($user, &$reactivated): void {
            if (! $reactivated && $retrieved->is($user)) {
                $reactivated = true;
                DB::table('users')->where('id', $user->id)->update(['deactivated_at' => null]);
            }
        });

        $this->assertSame(0, app(AnonymizeDeactivatedAccounts::class)());

        $user->refresh();
        $this->assertSame('Dupont', $user->last_name);
        $this->assertNull($user->anonymized_at);
    }

    public function test_expired_password_reset_tokens_are_deleted(): void
    {
        DB::table('password_reset_tokens')->insert([
            ['email' => 'expire@damsteel.fr', 'token' => 'empreinte', 'created_at' => now()->subMinutes(61)],
            ['email' => 'valide@damsteel.fr', 'token' => 'empreinte', 'created_at' => now()->subMinutes(30)],
        ]);

        $this->artisan('app:daily-maintenance')->assertSuccessful();

        $this->assertSame(['valide@damsteel.fr'], DB::table('password_reset_tokens')->pluck('email')->all());
    }

    public function test_a_failing_task_fails_the_command_without_skipping_the_others(): void
    {
        config(['auth.passwords.cassé' => [
            'provider' => 'users',
            'table' => 'table_inexistante',
            'expire' => 60,
            'throttle' => 60,
        ]]);
        $old = AuditLog::factory()->create(['created_at' => now()->subYears(2)]);

        $this->artisan('app:daily-maintenance')->assertFailed();

        $this->assertModelMissing($old);
    }

    public function test_cron_script_runs_the_maintenance_and_returns_its_exit_code(): void
    {
        // Processus séparé, forcé sur la base de test : il ne voit pas la
        // transaction du test, la base de test est vide de données.
        $result = Process::path(base_path())
            ->env([
                'APP_ENV' => 'testing',
                'DB_CONNECTION' => 'mysql',
                'DB_DATABASE' => 'planification_test',
                'DB_URL' => '',
                'CACHE_STORE' => 'array',
                'SESSION_DRIVER' => 'array',
                'MAIL_MAILER' => 'array',
            ])
            ->timeout(120)
            ->run([PHP_BINARY, 'cron/daily.php']);

        $this->assertSame(0, $result->exitCode(), $result->output().$result->errorOutput());
        $this->assertStringContainsString('Comptes anonymisés : 0.', $result->output());
    }

    public function test_cron_script_is_outside_the_public_directory(): void
    {
        $this->assertFileExists(base_path('cron/daily.php'));
        $this->assertStringNotContainsString('cron', implode(',', scandir(public_path())));
    }
}
