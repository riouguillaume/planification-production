<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Personnes planifiables (ressources humaines) du paramétrage
 * (spécification 002, lot A ; docs/DATABASE.md). Sans lien avec les comptes
 * utilisateurs (E14 bis) ; homonymes autorisés, donc aucune unicité (A4).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('people', function (Blueprint $table) {
            $table->id();
            $table->string('last_name', 100);
            $table->string('first_name', 100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('people');
    }
};
