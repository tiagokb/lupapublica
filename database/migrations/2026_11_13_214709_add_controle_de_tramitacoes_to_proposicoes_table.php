<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `status_sequencia` é a sequência do último passo informada pela Câmara;
     * `tramitacoes_ate_sequencia` é até onde as tramitações já foram baixadas.
     * Quando diferem, a linha do tempo da proposição precisa ser atualizada.
     */
    public function up(): void
    {
        Schema::table('proposicoes', function (Blueprint $table) {
            $table->unsignedInteger('status_sequencia')->nullable()->after('status_data_hora');
            $table->unsignedInteger('tramitacoes_ate_sequencia')->nullable()->after('sincronizada_em');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proposicoes', function (Blueprint $table) {
            $table->dropColumn(['status_sequencia', 'tramitacoes_ate_sequencia']);
        });
    }
};
