<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lien facultatif d'une personne planifiable vers son compte (ADR 0014,
 * E14 bis révisée). Nul : personne saisie à la main. Unique : un compte a au
 * plus une personne. RESTRICT : un compte ne se supprime pas (P9).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->unique()->constrained()->restrictOnDelete();
        });
    }

    /**
     * Les personnes sont conservées, sans leur lien : celles qui étaient
     * inactives redeviennent proposées (ADR 0014, « Retour arrière »).
     */
    public function down(): void
    {
        Schema::table('people', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropUnique(['user_id']);
            $table->dropColumn('user_id');
        });
    }
};
