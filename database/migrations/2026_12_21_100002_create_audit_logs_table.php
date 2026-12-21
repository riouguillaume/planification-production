<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Journal d'audit (P10, C8). Ajout seul : pas de updated_at.
 * Aucune colonne e-mail : l'adresse saisie sur un compte inconnu n'est pas
 * enregistrée (Q5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event', 64);
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->unsignedBigInteger('target_user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at');
            $table->index(['target_user_id', 'created_at']);
            $table->index(['actor_id', 'created_at']);
            $table->index(['event', 'created_at']);

            $table->foreign('actor_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('target_user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
