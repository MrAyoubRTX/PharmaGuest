<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commande', function (Blueprint $table) {
            $table->increments('id_commande');
            $table->timestamp('date_commande')->useCurrent();
            $table->enum('statut_commande', ['EN_ATTENTE', 'VALIDEE', 'PREPAREE', 'REMISE', 'ANNULEE'])->default('EN_ATTENTE');
            $table->decimal('montant_commande', 10, 2)->default(0);
            $table->unsignedInteger('id_client');
            $table->string('cin_pharmacien', 12)->nullable();
            $table->unsignedInteger('id_ordonnance')->nullable();
            $table->timestamp('date_remise')->nullable();
            $table->string('cin_pharmacien_remise', 12)->nullable();

            $table->foreign('id_client')->references('id_client')->on('client');
            $table->foreign('cin_pharmacien')->references('cin')->on('pharmacien');
            $table->foreign('cin_pharmacien_remise')->references('cin')->on('pharmacien');
            $table->foreign('id_ordonnance')->references('id_ordonnance')->on('ordonnance');
            $table->index(['statut_commande', 'date_commande'], 'idx_commande_statut_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('commande');
    }
};
