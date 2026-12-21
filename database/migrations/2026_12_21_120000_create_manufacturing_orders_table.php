<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ordres de fabrication (OF ; spécification 002, E1, E2, G5, G6, G8 ;
 * conception du lot C, § 2).
 *
 * - number : unique, OF terminés compris (G6). La collation de la connexion
 *   (utf8mb4_unicode_ci) rend la comparaison insensible à la casse, aux
 *   accents et aux espaces de fin (C-15) ; les espaces de début sont retirés
 *   par l'application. La ponctuation reste significative : « OF12 » et
 *   « OF-12 » peuvent coexister (C-44).
 * - completed_at : nul tant que l'OF n'est pas terminé (E2 bis).
 * - position : ordre manuel commun des lignes (E2 quinquies), entiers
 *   espacés ; pas d'unicité, l'ordre est départagé par l'identifiant.
 * - version : concurrence optimiste (G8), incrémentée seulement quand le
 *   numéro, la description ou l'état terminé changent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manufacturing_orders', function (Blueprint $table) {
            $table->id();
            $table->string('number', 50)->unique();
            $table->string('description', 255)->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->bigInteger('position')->index();
            $table->unsignedInteger('version')->default(1);
            $table->timestamps();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE manufacturing_orders ADD CONSTRAINT manufacturing_orders_version_check CHECK (version >= 1)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturing_orders');
    }
};
