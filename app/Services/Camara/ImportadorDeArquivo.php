<?php

namespace App\Services\Camara;

use Illuminate\Support\LazyCollection;

interface ImportadorDeArquivo
{
    /**
     * Grava as linhas de um arquivo anual e retorna quantas foram importadas.
     *
     * A importação deve ser idempotente: rodar duas vezes com o mesmo arquivo
     * produz o mesmo resultado.
     *
     * @param  LazyCollection<int, array<string, string|null>>  $linhas
     */
    public function importar(LazyCollection $linhas, int $ano): int;
}
