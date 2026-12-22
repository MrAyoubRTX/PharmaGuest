<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // CIF : (commande, produit) -> preparateur ; I1 : FK composee
        Schema::create('preparer', function (Blueprint $table) {
            $table->unsignedInteger('id_commande');
            $table->unsignedInteger('id_produit');
            $table->string('cin_preparateur', 12);
            $table->timestamp('date_preparation')->useCurrent();

            $table->primary(['id_commande', 'id_produit']);
            $table->foreign(['id_commande', 'id_produit'])->references(['id_commande', 'id_produit'])->on('ligne_commande');
            $table->foreign('cin_preparateur')->references('cin')->on('preparateur');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('preparer');
    }
};
