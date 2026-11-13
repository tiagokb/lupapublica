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
        Schema::create('despesas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('deputado_id')->nullable();
            $table->unsignedSmallInteger('ano');
            $table->unsignedTinyInteger('mes');
            $table->text('tipo_despesa');
            $table->text('fornecedor')->nullable();
            $table->string('cnpj_cpf_fornecedor', 30)->nullable();
            $table->dateTime('data_emissao')->nullable();
            $table->decimal('valor_documento', 12, 2)->default(0);
            $table->decimal('valor_glosa', 12, 2)->default(0);
            $table->decimal('valor_liquido', 12, 2)->default(0);
            $table->unsignedBigInteger('id_documento')->nullable();
            $table->text('url_documento')->nullable();
            $table->timestamps();

            $table->index(['deputado_id', 'ano', 'mes']);
            $table->index('ano');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('despesas');
    }
};
