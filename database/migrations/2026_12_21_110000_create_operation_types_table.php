<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Types d'opérations du paramétrage (spécification 002, lot A ; docs/DATABASE.md).
 *
 * Le nom est unique, types archivés compris (A3). La collation de la
 * connexion (utf8mb4_unicode_ci) rend la comparaison insensible à la casse,
 * aux accents et aux espaces de fin (A5, QA12 modifiée) ; les espaces de
 * début sont retirés par l'application.
 * La couleur est une clé de la palette fermée du design system (E16 bis),
 * partageable entre plusieurs types (A7 modifiée).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operation_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('color', 20);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE operation_types ADD CONSTRAINT operation_types_color_check CHECK (color IN ('blue', 'green', 'pink', 'sky_blue', 'yellow', 'purple', 'teal', 'gray'))");
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operation_types');
    }
};
