<?php

namespace App\Jobs;

use App\Enums\ArquivoCamara;
use App\Services\Camara\BaixadorDeArquivos;
use App\Services\Camara\LeitorCsv;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/**
 * Verifica se um arquivo anual da Câmara mudou e, se mudou, reimporta o ano.
 */
class SincronizarArquivoAnual implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public int $timeout = 1200;

    public int $uniqueFor = 3600;

    public function __construct(
        public ArquivoCamara $arquivo,
        public int $ano,
        public bool $forcar = false,
    ) {}

    public function uniqueId(): string
    {
        return "{$this->arquivo->value}-{$this->ano}";
    }

    public function handle(BaixadorDeArquivos $baixador, LeitorCsv $leitor, Container $container): void
    {
        $baixado = $baixador->baixarSeAlterado($this->arquivo, $this->ano, $this->forcar);

        if ($baixado === null) {
            return;
        }

        try {
            $linhas = $container->make($this->arquivo->importador())
                ->importar($leitor->linhas($baixado->caminho), $this->ano);

            $baixador->registrarImportacao($this->arquivo, $this->ano, $baixado, $linhas);

            Log::info('Arquivo da Câmara importado', [
                'arquivo' => $this->arquivo->value,
                'ano' => $this->ano,
                'linhas' => $linhas,
            ]);
        } finally {
            @unlink($baixado->caminho);
        }
    }
}
