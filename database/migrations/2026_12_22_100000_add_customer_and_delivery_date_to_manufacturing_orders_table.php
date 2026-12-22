<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Client et délai d'un OF (spécification 003, I2, R4, R6, R21 ; E1 révisée).
 *
 * Facultatifs tous les deux : les OF existants restent sans client ni délai.
 * Le délai est une date civile (DATE), sans heure ni fuseau. Comme le numéro
 * et la description, ces champs incrémentent la version de l'OF (G8).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('manufacturing_orders', function (Blueprint $table) {
            $table->string('customer', 100)->nullable()->after('description');
            $table->date('delivery_date')->nullable()->after('customer');
        });
    }

    public function down(): void
    {
        Schema::table('manufacturing_orders', function (Blueprint $table) {
            $table->dropColumn(['customer', 'delivery_date']);
        });
    }
};
