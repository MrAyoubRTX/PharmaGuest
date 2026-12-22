<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouvement_stock', function (Blueprint $table) {
            $table->increments('id_mouvement');
            $table->enum('type_mouvement', ['ENTREE', 'SORTIE']);
            $table->integer('qte_mouvement');
            $table->timestamp('date_mouvement')->useCurrent();
            $table->string('motif', 200);
            $table->unsignedInteger('id_lot');
            $table->string('cin_gestionnaire', 12)->nullable();
            $table->unsignedInteger('id_commande')->nullable();

            $table->foreign('id_lot')->references('id_lot')->on('lot_stock');
            $table->foreign('cin_gestionnaire')->references('cin')->on('gestionnaire_stock');
            $table->foreign('id_commande')->references('id_commande')->on('commande');
        });

        DB::statement('ALTER TABLE mouvement_stock ADD CONSTRAINT chk_mvt_qte CHECK (qte_mouvement > 0)');
        // XT du stock : soit un gestionnaire, soit une commande
        DB::statement('ALTER TABLE mouvement_stock ADD CONSTRAINT chk_mvt_xt CHECK ((cin_gestionnaire IS NULL) <> (id_commande IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvement_stock');
    }
};
