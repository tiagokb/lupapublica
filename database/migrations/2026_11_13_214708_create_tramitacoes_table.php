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
        Schema::create('tramitacoes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('proposicao_id');
            $table->unsignedInteger('sequencia');
            $table->dateTime('data_hora')->nullable();
            $table->string('sigla_orgao', 30)->nullable();
            $table->text('descricao_tramitacao')->nullable();
            $table->text('descricao_situacao')->nullable();
            $table->text('despacho')->nullable();
            $table->text('regime')->nullable();
            $table->text('url')->nullable();
            $table->timestamps();

            $table->unique(['proposicao_id', 'sequencia']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tramitacoes');
    }
};
