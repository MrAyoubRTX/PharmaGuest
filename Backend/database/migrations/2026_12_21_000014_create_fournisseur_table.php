<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fournisseur', function (Blueprint $table) {
            $table->increments('id_fournisseur');
            $table->string('raison_sociale', 100);
            $table->string('contact', 100)->nullable();
            $table->string('tel_fournisseur', 20)->nullable();
            $table->string('email_fournisseur', 100)->nullable();
            $table->string('adresse_fournisseur', 200)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fournisseur');
    }
};
