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
        Schema::create('deputados', function (Blueprint $table) {
            $table->unsignedBigInteger('id')->primary();
            $table->string('nome')->index();
            $table->string('sigla_partido', 30)->nullable()->index();
            $table->char('sigla_uf', 2)->nullable();
            $table->unsignedSmallInteger('id_legislatura');
            $table->string('url_foto')->nullable();
            $table->string('email')->nullable();
            $table->boolean('em_exercicio')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('deputados');
    }
};
