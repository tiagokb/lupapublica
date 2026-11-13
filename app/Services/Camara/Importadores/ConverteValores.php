<?php

namespace App\Services\Camara\Importadores;

/**
 * Conversões comuns para os valores textuais dos CSVs da Câmara.
 */
trait ConverteValores
{
    /**
     * Identificadores numéricos; "0" e vazio significam ausência.
     */
    protected function id(?string $valor): ?int
    {
        $numero = (int) $valor;

        return $numero > 0 ? $numero : null;
    }

    protected function booleano(?string $valor): ?bool
    {
        return $valor === null ? null : $valor === '1';
    }

    /**
     * Valores monetários vêm com ponto decimal ("114.74").
     */
    protected function decimal(?string $valor): string
    {
        return $valor === null ? '0' : $valor;
    }
}
