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
        Schema::create('proposicoes', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('sigla_tipo', 20);
            $table->unsignedInteger('numero');
            $table->unsignedSmallInteger('ano');
            $table->text('descricao_tipo')->nullable();
            $table->text('ementa')->nullable();
            $table->text('ementa_detalhada')->nullable();
            $table->text('keywords')->nullable();
            $table->dateTime('data_apresentacao')->nullable()->index();
            $table->text('url_inteiro_teor')->nullable();
            $table->dateTime('status_data_hora')->nullable()->index();
            $table->string('status_sigla_orgao', 30)->nullable();
            $table->text('status_regime')->nullable();
            $table->text('status_descricao_tramitacao')->nullable();
            $table->text('status_descricao_situacao')->nullable();
            $table->text('status_despacho')->nullable();
            $table->text('status_apreciacao')->nullable();
            $table->dateTime('sincronizada_em')->nullable();
            $table->timestamps();

            $table->index(['sigla_tipo', 'numero', 'ano']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proposicoes');
    }
};
