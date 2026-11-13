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
        Schema::create('arquivos_sincronizados', function (Blueprint $table) {
            $table->id();
            $table->string('arquivo', 50);
            $table->unsignedSmallInteger('ano');
            $table->text('url');
            $table->string('etag')->nullable();
            $table->string('last_modified')->nullable();
            $table->unsignedBigInteger('tamanho')->nullable();
            $table->unsignedInteger('linhas_importadas')->nullable();
            $table->dateTime('verificado_em')->nullable();
            $table->dateTime('importado_em')->nullable();
            $table->timestamps();

            $table->unique(['arquivo', 'ano']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('arquivos_sincronizados');
    }
};
