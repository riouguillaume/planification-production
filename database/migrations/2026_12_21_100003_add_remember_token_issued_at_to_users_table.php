<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Date d'émission du jeton « Rester connecté » (décision D4, critère 25) :
 * permet au serveur de refuser un cookie de plus de 30 jours, même si le
 * navigateur le présente encore. Ajout seul, sans perte de données.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('remember_token_issued_at')->nullable()->after('remember_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('remember_token_issued_at');
        });
    }
};
