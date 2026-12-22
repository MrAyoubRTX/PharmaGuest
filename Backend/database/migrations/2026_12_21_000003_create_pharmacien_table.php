<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pharmacien', function (Blueprint $table) {
            $table->string('cin', 12)->primary();
            $table->string('numero_inscription_ordre', 30)->nullable()->unique();

            $table->foreign('cin')->references('cin')->on('personnel')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pharmacien');
    }
};
