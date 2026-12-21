<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Adapte la table users à l'authentification (spécification 001, docs/DATABASE.md).
 *
 * Supprime name et email_verified_at (autorisé par l'utilisateur, table vide),
 * ajoute nom, prénom, rôle, dates d'activation, de désactivation et
 * d'anonymisation, et les colonnes TOTP de Fortify (dont la migration n'est
 * pas publiée pour éviter un doublon).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['name', 'email_verified_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('last_name', 100)->after('id');
            $table->string('first_name', 100)->after('last_name');
            $table->string('role', 20)->after('email');
            $table->string('password')->nullable()->change();
            $table->text('two_factor_secret')->nullable()->after('password');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->timestamp('activated_at')->nullable()->after('remember_token');
            $table->timestamp('deactivated_at')->nullable()->after('activated_at');
            $table->unsignedBigInteger('deactivated_by')->nullable()->after('deactivated_at');
            // Q3 : nom, prénom et e-mail anonymisés 12 mois après la désactivation.
            $table->timestamp('anonymized_at')->nullable()->after('deactivated_by');

            $table->index(['role', 'deactivated_at']);
            $table->foreign('deactivated_by')->references('id')->on('users')->restrictOnDelete();
        });

        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN ('super_admin', 'admin', 'user'))");
        }
    }

    public function down(): void
    {
        if (DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE users DROP CHECK users_role_check');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['deactivated_by']);
            $table->dropIndex(['role', 'deactivated_at']);
            $table->dropColumn([
                'last_name',
                'first_name',
                'role',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'activated_at',
                'deactivated_at',
                'deactivated_by',
                'anonymized_at',
            ]);
        });

        // Le contenu de name ne peut pas être reconstitué : colonne recréée nullable.
        // Le retour de password en NOT NULL échoue si un compte non activé existe.
        Schema::table('users', function (Blueprint $table) {
            $table->string('name')->nullable()->after('id');
            $table->timestamp('email_verified_at')->nullable()->after('email');
            $table->string('password')->nullable(false)->change();
        });
    }
};
