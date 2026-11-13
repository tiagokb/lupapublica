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
        Schema::create('proposicao_autores', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('proposicao_id');
            $table->unsignedInteger('ordem_assinatura');
            $table->unsignedBigInteger('deputado_id')->nullable()->index();
            $table->text('nome');
            $table->text('tipo')->nullable();
            $table->string('sigla_partido', 30)->nullable();
            $table->char('sigla_uf', 2)->nullable();
            $table->boolean('proponente')->default(false);
            $table->timestamps();

            $table->unique(['proposicao_id', 'ordem_assinatura']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('proposicao_autores');
    }
};
