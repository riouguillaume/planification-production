<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Affectation des personnes aux opérations (spécification 002, lot E :
 * LE1, LE5, LE7 ; conception des lots D et E, § 1).
 *
 * - Clé primaire (operation_id, person_id) : une personne est affectée au
 *   plus une fois à une opération ; elle sert aussi la lecture des
 *   affectations d'une fenêtre (whereIn operation_id).
 * - La suppression d'une opération (ou de son OF) retire ses affectations
 *   (ON DELETE CASCADE, LE7) ; une personne affectée ne peut pas être
 *   supprimée (ON DELETE RESTRICT, filet du refus applicatif de LE5).
 * - Index person_id : contrôle « personne affectée ? » à la suppression.
 * - Pas d'horodatage.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('operation_person', function (Blueprint $table) {
            $table->foreignId('operation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('person_id')->constrained('people')->restrictOnDelete();

            $table->primary(['operation_id', 'person_id']);
            $table->index('person_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('operation_person');
    }
};
