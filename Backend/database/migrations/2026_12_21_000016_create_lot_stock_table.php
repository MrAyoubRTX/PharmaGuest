<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lot_stock', function (Blueprint $table) {
            $table->increments('id_lot');
            $table->string('numero_lot', 30);
            $table->date('date_reception');
            $table->date('date_peremption');
            $table->integer('qte_initiale');
            $table->integer('qte_actuelle')->default(0);
            $table->unsignedInteger('id_produit');
            $table->string('cin_gestionnaire', 12);
            $table->unsignedInteger('id_cmd_fourn')->nullable();

            $table->foreign('id_produit')->references('id_produit')->on('produit');
            $table->foreign('cin_gestionnaire')->references('cin')->on('gestionnaire_stock');
            $table->foreign('id_cmd_fourn')->references('id_cmd_fourn')->on('commande_fournisseur');
            $table->index('date_peremption', 'idx_lot_peremption');
        });

        DB::statement('ALTER TABLE lot_stock ADD CONSTRAINT chk_lot_qte_initiale CHECK (qte_initiale > 0)');
        DB::statement('ALTER TABLE lot_stock ADD CONSTRAINT chk_lot_qte_actuelle CHECK (qte_actuelle >= 0)');
        DB::statement('ALTER TABLE lot_stock ADD CONSTRAINT chk_lot_dates CHECK (date_peremption > date_reception)');
    }

    public function down(): void
    {
        Schema::dropIfExists('lot_stock');
    }
};
