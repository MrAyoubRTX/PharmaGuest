<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produit', function (Blueprint $table) {
            $table->increments('id_produit');
            $table->string('nom_commercial', 100);
            $table->enum('type_produit', ['MEDICAMENT', 'PARAPHARMACIE'])->default('MEDICAMENT');
            $table->string('forme', 50)->nullable();
            $table->string('dosage', 30)->nullable();
            $table->decimal('prix_achat', 10, 2);
            $table->decimal('prix_vente', 10, 2);
            $table->integer('seuil_alerte')->default(0);
            $table->boolean('ordonnance_obligatoire')->default(false);
            $table->unsignedInteger('id_categorie');

            $table->foreign('id_categorie')->references('id_categorie')->on('categorie');
            $table->index(['nom_commercial', 'type_produit'], 'idx_produit_nom_type');
        });

        DB::statement('ALTER TABLE produit ADD CONSTRAINT chk_produit_prix_achat CHECK (prix_achat >= 0)');
        DB::statement('ALTER TABLE produit ADD CONSTRAINT chk_produit_prix_vente CHECK (prix_vente >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('produit');
    }
};
