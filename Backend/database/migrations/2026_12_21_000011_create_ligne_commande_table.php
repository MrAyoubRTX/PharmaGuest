<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ligne_commande', function (Blueprint $table) {
            $table->unsignedInteger('id_commande');
            $table->unsignedInteger('id_produit');
            $table->integer('qte_vendue');
            $table->decimal('prix_unitaire', 10, 2);

            $table->primary(['id_commande', 'id_produit']);
            $table->foreign('id_commande')->references('id_commande')->on('commande');
            $table->foreign('id_produit')->references('id_produit')->on('produit');
        });

        DB::statement('ALTER TABLE ligne_commande ADD CONSTRAINT chk_ligne_qte_vendue CHECK (qte_vendue > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('ligne_commande');
    }
};
