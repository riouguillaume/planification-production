<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Retour arrière jusqu'à une migration donnée, indépendant des migrations
 * ajoutées par la suite : le nombre d'étapes est calculé depuis la table
 * `migrations`, dans l'ordre utilisé par `migrate:rollback --step`
 * (lot décroissant, puis nom décroissant).
 */
trait RollsBackMigrations
{
    /**
     * Annule la migration $name et toutes celles exécutées après elle.
     *
     * @param  string  $name  nom du fichier de migration, sans extension
     */
    protected function rollBackThrough(string $name): void
    {
        $applied = DB::table('migrations')
            ->orderByDesc('batch')
            ->orderByDesc('migration')
            ->pluck('migration')
            ->all();

        $position = array_search($name, $applied, true);

        if ($position === false) {
            throw new RuntimeException("Migration non exécutée : {$name}.");
        }

        Artisan::call('migrate:rollback', ['--step' => $position + 1]);
    }
}
