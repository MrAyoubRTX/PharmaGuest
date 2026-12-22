<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personnel', function (Blueprint $table) {
            $table->string('cin', 12)->primary();
            $table->string('nom_personnel', 50);
            $table->string('prenom_personnel', 50);
            $table->date('date_naissance');
            $table->string('ville', 50);
            $table->string('adresse_personnel', 200)->nullable();
            $table->string('tel_personnel', 20);
            $table->string('email_personnel', 100)->unique();
            $table->string('mot_de_passe', 255);
            $table->timestamp('date_creation')->useCurrent();
            $table->boolean('actif')->default(true);
            $table->string('photo', 255)->nullable();
            $table->enum('role', ['ADMINISTRATEUR', 'PHARMACIEN', 'PREPARATEUR', 'GESTIONNAIRE']);

            $table->index(['nom_personnel', 'prenom_personnel'], 'idx_personnel_nom_prenom');
            $table->index(['role', 'actif'], 'idx_personnel_role_actif');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personnel');
    }
};
