<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Reprise (ADR 0014) : crée la personne liée de chaque compte administrateur
 * ou utilisateur qui n'en a pas. Un compte désactivé donne une personne
 * inactive (état déduit du compte) ; un compte anonymisé est ignoré.
 *
 * Aucune fusion avec une personne de même nom saisie à la main. Relancer ne
 * crée pas de seconde personne. SQL direct : indépendant des modèles futurs.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('people')->insertUsing(
            ['user_id', 'last_name', 'first_name', 'created_at', 'updated_at'],
            DB::table('users')
                ->leftJoin('people as linked', 'linked.user_id', '=', 'users.id')
                ->whereNull('linked.id')
                ->whereIn('users.role', ['admin', 'user'])
                ->whereNull('users.anonymized_at')
                ->orderBy('users.id')
                ->select(['users.id', 'users.last_name', 'users.first_name'])
                ->selectRaw('?, ?', [$now, $now]),
        );
    }

    /**
     * Rien n'est supprimé : ces personnes peuvent déjà être affectées.
     */
    public function down(): void
    {
        //
    }
};
