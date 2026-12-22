<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Commentaire libre d'une opération (spécification 002, LG1).
 *
 * Facultatif : les opérations existantes restent sans commentaire. Comme la
 * période et les affectations, il incrémente la version de l'opération (LD8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('operations', function (Blueprint $table) {
            $table->string('comment', 500)->nullable()->after('end_half_day');
        });
    }

    public function down(): void
    {
        Schema::table('operations', function (Blueprint $table) {
            $table->dropColumn('comment');
        });
    }
};
