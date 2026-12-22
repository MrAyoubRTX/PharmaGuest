<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Jetons d'API Sanctum (seule migration hors schéma métier).
     *
     * Différence avec la migration fournie par Sanctum : le propriétaire du jeton est
     * un membre du PERSONNEL, identifié par son CIN (VARCHAR(12)) et non par un entier.
     * $table->morphs('tokenable') créerait tokenable_id en BIGINT UNSIGNED :
     * les colonnes polymorphiques sont donc déclarées à la main.
     */
    public function up(): void
    {
        Schema::create('personal_access_tokens', function (Blueprint $table) {
            // Clé du jeton : reste un entier auto-incrémenté (format "id|secret" de Sanctum).
            $table->id();

            // Propriétaire polymorphique : classe du modèle + CIN (même type que personnel.cin).
            $table->string('tokenable_type');
            $table->string('tokenable_id', 12);
            $table->index(['tokenable_type', 'tokenable_id']);

            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personal_access_tokens');
    }
};
