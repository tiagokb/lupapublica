<?php

namespace App\Services\Camara;

/**
 * Arquivo anual baixado para um caminho local, com os metadados da versão.
 */
final readonly class ArquivoBaixado
{
    public function __construct(
        public string $caminho,
        public ?string $etag,
        public ?string $lastModified,
        public ?int $tamanho,
    ) {}
}
