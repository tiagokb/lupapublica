<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('votos', function (Blueprint $table) {
            $table->id();
            $table->string('votacao_id', 30);
            $table->unsignedBigInteger('deputado_id')->index();
            $table->string('voto', 30)->nullable();
            $table->dateTime('data_hora_voto')->nullable();
            $table->string('sigla_partido', 30)->nullable();
            $table->char('sigla_uf', 2)->nullable();
            $table->timestamps();

            $table->unique(['votacao_id', 'deputado_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('votos');
    }
};
