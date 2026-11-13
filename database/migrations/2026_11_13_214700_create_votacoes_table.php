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
        Schema::create('votacoes', function (Blueprint $table) {
            $table->string('id', 30)->primary();
            $table->date('data')->index();
            $table->dateTime('data_hora_registro')->nullable();
            $table->unsignedBigInteger('id_orgao')->nullable();
            $table->string('sigla_orgao', 30)->nullable();
            $table->unsignedBigInteger('id_evento')->nullable();
            $table->boolean('aprovacao')->nullable();
            $table->unsignedSmallInteger('votos_sim')->default(0);
            $table->unsignedSmallInteger('votos_nao')->default(0);
            $table->unsignedSmallInteger('votos_outros')->default(0);
            $table->text('descricao')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('votacoes');
    }
};
