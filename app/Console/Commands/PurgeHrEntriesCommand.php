<?php

namespace App\Console\Commands;

use App\Actions\Planning\PurgeHrEntries;
use App\Models\HrEntry;
use App\Support\HalfDay;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Purge des entrées RH anciennes (LK12, RH-M1).
 *
 * Volontairement absente de DailyMaintenanceCommand::tasks() : à y ajouter
 * une fois la durée de conservation validée par l'utilisateur (ADR 0006).
 *
 * Ni nom ni catégorie dans la sortie : elle peut finir dans un journal ou un
 * e-mail de rapport.
 */
#[Signature('app:purge-hr-entries {--dry-run : Liste les entrées concernées sans rien supprimer}')]
#[Description('Supprime les entrées RH terminées depuis plus longtemps que la durée de conservation')]
class PurgeHrEntriesCommand extends Command
{
    public function handle(PurgeHrEntries $purge): int
    {
        try {
            $months = PurgeHrEntries::retentionMonths();
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage().' Aucune entrée supprimée.');

            return self::FAILURE;
        }

        $this->line("Conservation : {$months} mois. Entrées RH terminées avant le ".PurgeHrEntries::oldestKeptDay()->format('d/m/Y').'.');

        if ($this->option('dry-run')) {
            $this->list($purge);
        } else {
            $this->info("Entrées RH supprimées : {$purge()}.");
        }

        return self::SUCCESS;
    }

    private function list(PurgeHrEntries $purge): void
    {
        $entries = $purge->expired()->orderBy('end_half_day')->orderBy('id')->get(['id', 'start_half_day', 'end_half_day']);

        if ($entries->isNotEmpty()) {
            $this->table(['Entrée', 'Période'], $entries->map(fn (HrEntry $entry): array => [
                $entry->id,
                HalfDay::periodLabel($entry->start_half_day, $entry->end_half_day),
            ])->all());
        }

        $this->info("Simulation : {$entries->count()} entrée(s) RH à supprimer, aucune supprimée.");
    }
}
