<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('facture', function (Blueprint $table) {
            $table->increments('id_facture');
            $table->string('numero_facture', 30)->unique();
            $table->date('date_emission');
            $table->decimal('montant_ht', 10, 2);
            $table->decimal('tva', 10, 2);
            $table->decimal('montant_ttc', 10, 2);
            $table->enum('statut_facture', ['EN_ATTENTE', 'PAYEE', 'ANNULEE'])->default('EN_ATTENTE');
            $table->enum('mode_paiement', ['ESPECES', 'CARTE', 'CHEQUE'])->nullable();
            $table->unsignedInteger('id_commande')->unique();

            $table->foreign('id_commande')->references('id_commande')->on('commande');
            $table->index(['statut_facture', 'date_emission'], 'idx_facture_statut_date');
        });

        DB::statement('ALTER TABLE facture ADD CONSTRAINT chk_facture_ttc CHECK (montant_ttc = montant_ht + tva)');
        DB::statement("ALTER TABLE facture ADD CONSTRAINT chk_facture_paiement CHECK (statut_facture <> 'PAYEE' OR mode_paiement IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('facture');
    }
};
