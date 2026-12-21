<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Opérations d'un OF (spécification 002, E7 à E9 ; conception du lot C,
 * § 2). Au lot C, elles sont seulement affichées (LC2).
 *
 * - Les demi-journées sont des index entiers (App\Support\HalfDay) :
 *   start_half_day est la première demi-journée occupée, end_half_day la
 *   demi-journée qui suit la dernière (borne exclusive).
 * - La suppression d'un OF supprime ses opérations (C-17, ON DELETE
 *   CASCADE). Un type d'opération utilisé ne peut pas être supprimé
 *   (ON DELETE RESTRICT) : il est archivé (C-42).
 * - L'index (start_half_day, end_half_day) sert la lecture d'une fenêtre
 *   (start_half_day < fin AND end_half_day > début).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('manufacturing_order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('operation_type_id')->constrained()->restrictOnDelete();
            $table->integer('start_half_day');
            $table->integer('end_half_day');
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();

            $table->index(['start_half_day', 'end_half_day']);
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE operations ADD CONSTRAINT operations_half_days_check CHECK (end_half_day > start_half_day)');
            DB::statement('ALTER TABLE operations ADD CONSTRAINT operations_version_check CHECK (version >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('operations');
    }
};
