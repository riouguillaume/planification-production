<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Affectation des machines aux opérations (spécification 002, lot E :
 * LE1, LE5, LE7 ; conception des lots D et E, § 1).
 *
 * - Clé primaire (operation_id, machine_id) : une machine est affectée au
 *   plus une fois à une opération ; elle sert aussi la lecture des
 *   affectations d'une fenêtre (whereIn operation_id).
 * - La suppression d'une opération (ou de son OF) retire ses affectations
 *   (ON DELETE CASCADE, LE7) ; une machine affectée ne peut pas être
 *   supprimée (ON DELETE RESTRICT, filet du refus applicatif de LE5).
 * - Index machine_id : contrôle « machine affectée ? » à la suppression.
 * - Pas d'horodatage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_operation', function (Blueprint $table) {
            $table->foreignId('machine_id')->constrained()->restrictOnDelete();
            $table->foreignId('operation_id')->constrained()->cascadeOnDelete();

            $table->primary(['operation_id', 'machine_id']);
            $table->index('machine_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_operation');
    }
};
