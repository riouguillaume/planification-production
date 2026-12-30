<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Catégories et entrées de planning RH (spécification 002, section 21 ;
 * ADR 0018). Migration additive : aucune table existante n'est modifiée ;
 * son retour arrière ne perd que ces deux tables.
 *
 * - Le nom d'une catégorie est unique, archivées comprises, comparé comme
 *   celui d'un type d'opération (collation de la connexion).
 * - Les demi-journées sont des index entiers, fin exclusive (App\Support\HalfDay).
 * - Ni une catégorie utilisée ni une personne qui a des entrées ne peut être
 *   supprimée (ON DELETE RESTRICT).
 * - L'index (person_id, start_half_day) sert le contrôle de chevauchement et
 *   la clé étrangère ; l'autre sert la lecture d'une période.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hr_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->string('color', 7);
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('hr_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('person_id');
            $table->foreignId('hr_category_id');
            $table->integer('start_half_day');
            $table->integer('end_half_day');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['person_id', 'start_half_day']);
            $table->index(['start_half_day', 'end_half_day']);
            $table->foreign('person_id')->references('id')->on('people')->restrictOnDelete();
            $table->foreign('hr_category_id')->references('id')->on('hr_categories')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE hr_categories ADD CONSTRAINT hr_categories_color_check CHECK (REGEXP_LIKE(color, '^#[0-9A-F]{6}$', 'c'))");
            DB::statement('ALTER TABLE hr_entries ADD CONSTRAINT hr_entries_half_days_check CHECK (end_half_day > start_half_day)');
            DB::statement('ALTER TABLE hr_entries ADD CONSTRAINT hr_entries_version_check CHECK (version >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_entries');
        Schema::dropIfExists('hr_categories');
    }
};
