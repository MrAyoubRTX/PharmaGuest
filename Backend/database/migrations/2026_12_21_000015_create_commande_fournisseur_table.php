<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('commande_fournisseur', function (Blueprint $table) {
            $table->increments('id_cmd_fourn');
            $table->date('date_cmd_fourn');
            $table->date('date_livraison_prevue')->nullable();
            $table->enum('statut_cmd_fourn', ['EN_COURS', 'LIVREE', 'ANNULEE'])->default('EN_COURS');
            $table->decimal('montant_cmd_fourn', 10, 2)->default(0);
            $table->integer('qte_commandee');
            $table->unsignedInteger('id_fournisseur');
            $table->unsignedInteger('id_produit');
            $table->string('cin_gestionnaire', 12);

            $table->foreign('id_fournisseur')->references('id_fournisseur')->on('fournisseur');
            $table->foreign('id_produit')->references('id_produit')->on('produit');
            $table->foreign('cin_gestionnaire')->references('cin')->on('gestionnaire_stock');
        });

        DB::statement('ALTER TABLE commande_fournisseur ADD CONSTRAINT chk_cmd_fourn_qte CHECK (qte_commandee > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('commande_fournisseur');
    }
};
