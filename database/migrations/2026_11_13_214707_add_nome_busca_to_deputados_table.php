<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nome sem acentos e em minúsculas, usado na busca. Preenchido pela
     * sincronização de deputados (rode `camara:sincronizar` após migrar).
     */
    public function up(): void
    {
        Schema::table('deputados', function (Blueprint $table) {
            $table->string('nome_busca')->default('')->index()->after('nome');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('deputados', function (Blueprint $table) {
            $table->dropColumn('nome_busca');
        });
    }
};
