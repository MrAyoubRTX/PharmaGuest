<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client', function (Blueprint $table) {
            $table->increments('id_client');
            $table->string('nom_client', 50);
            $table->string('prenom_client', 50);
            $table->string('tel_client', 20)->nullable();
            $table->string('email_client', 100)->nullable();
            $table->string('adresse_client', 200)->nullable();

            $table->index(['nom_client', 'prenom_client'], 'idx_client_nom_prenom');
            $table->index('tel_client', 'idx_client_tel');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client');
    }
};
