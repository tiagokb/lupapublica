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
        Schema::create('votacao_proposicao', function (Blueprint $table) {
            $table->id();
            $table->string('votacao_id', 30);
            $table->unsignedBigInteger('proposicao_id')->index();
            $table->timestamps();

            $table->unique(['votacao_id', 'proposicao_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('votacao_proposicao');
    }
};
