<?php

namespace App\Console\Commands;

use App\Models\AuditLog;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Throwable;

/**
 * Tâches de maintenance quotidiennes, lancées par cron/daily.php (ADR 0006).
 *
 * Chaque tâche est idempotente. Une tâche en échec n'empêche pas les
 * suivantes ; la commande se termine alors en échec, pour que la tâche
 * planifiée OVH le signale.
 */
#[Signature('app:daily-maintenance')]
#[Description('Purge du journal (12 mois), anonymisation des comptes désactivés, suppression des jetons expirés')]
class DailyMaintenanceCommand extends Command
{
    public function handle(): int
    {
        $succeeded = true;

        foreach ($this->tasks() as [$command, $arguments]) {
            $succeeded = $this->runTask($command, $arguments) && $succeeded;
        }

        return $succeeded ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<array{0: string, 1: array<string, mixed>}>
     */
    private function tasks(): array
    {
        $tasks = [
            // C8, critère 21 : entrées du journal de plus de 12 mois.
            ['model:prune', ['--model' => [AuditLog::class]]],
            // Q3 : comptes désactivés depuis plus de 12 mois.
            ['app:anonymize-deactivated-accounts', []],
        ];

        // Jetons expirés de chaque broker déclaré (mot de passe oublié, activation).
        foreach (array_keys(config('auth.passwords')) as $broker) {
            $tasks[] = ['auth:clear-resets', ['name' => $broker]];
        }

        return $tasks;
    }

    /**
     * @param  array<string, mixed>  $arguments
     */
    private function runTask(string $command, array $arguments): bool
    {
        try {
            $status = $this->call($command, $arguments);
        } catch (Throwable $exception) {
            report($exception);
            $status = self::FAILURE;
        }

        if ($status !== self::SUCCESS) {
            $this->error("Échec de la tâche {$command}.");
        }

        return $status === self::SUCCESS;
    }
}
