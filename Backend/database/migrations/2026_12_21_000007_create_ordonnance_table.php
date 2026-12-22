<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ordonnance', function (Blueprint $table) {
            $table->increments('id_ordonnance');
            $table->string('medecin_prescripteur', 100);
            $table->date('date_ordonnance');
            $table->enum('statut_ordonnance', ['EN_ATTENTE', 'ACCEPTEE', 'REFUSEE'])->default('EN_ATTENTE');
            $table->unsignedInteger('id_client');
            $table->string('cin_pharmacien', 12)->nullable();

            $table->foreign('id_client')->references('id_client')->on('client');
            $table->foreign('cin_pharmacien')->references('cin')->on('pharmacien');
            $table->index(['statut_ordonnance', 'date_ordonnance'], 'idx_ordonnance_statut_date');
        });

        DB::statement("ALTER TABLE ordonnance ADD CONSTRAINT chk_ordonnance_pharmacien CHECK (statut_ordonnance = 'EN_ATTENTE' OR cin_pharmacien IS NOT NULL)");
    }

    public function down(): void
    {
        Schema::dropIfExists('ordonnance');
    }
};
