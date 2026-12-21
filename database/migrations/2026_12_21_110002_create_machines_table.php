<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Machines du paramétrage (spécification 002, lot A ; docs/DATABASE.md).
 *
 * Le nom est unique (A4) ; la collation de la connexion
 * (utf8mb4_unicode_ci) rend la comparaison insensible à la casse, aux
 * accents et aux espaces de fin (A5, QA12 modifiée). Descriptif facultatif.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
