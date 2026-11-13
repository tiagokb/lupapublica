<?php

namespace App\Services\Camara;

use App\Enums\ArquivoCamara;
use App\Models\ArquivoSincronizado;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Baixa um arquivo anual da Câmara só quando ele mudou desde a última importação.
 *
 * A versão é comparada pelos cabeçalhos ETag, Last-Modified e Content-Length de
 * uma requisição HEAD, então verificar um arquivo inalterado custa uma única
 * requisição leve.
 */
class BaixadorDeArquivos
{
    /**
     * Retorna o arquivo baixado, ou null se ele não mudou ou ainda não foi publicado.
     */
    public function baixarSeAlterado(ArquivoCamara $arquivo, int $ano, bool $forcar = false): ?ArquivoBaixado
    {
        $url = $arquivo->url($ano);
        $registro = ArquivoSincronizado::firstOrNew(['arquivo' => $arquivo, 'ano' => $ano], ['url' => $url]);

        $cabecalhos = $this->cliente()->head($url);

        if ($cabecalhos->notFound()) {
            return null;
        }

        $cabecalhos->throw();

        $registro->forceFill(['url' => $url, 'verificado_em' => now()])->save();

        if (! $forcar && $this->mesmaVersao($registro, $cabecalhos)) {
            return null;
        }

        $extensao = str_ends_with($url, '.zip') ? 'csv.zip' : 'csv';
        $relativo = "camara/{$arquivo->value}-{$ano}-".Str::random(8).".{$extensao}";
        Storage::disk('local')->makeDirectory('camara');
        $caminho = Storage::disk('local')->path($relativo);

        $download = $this->cliente()
            ->timeout(config('camara.timeout_download'))
            ->sink($caminho)
            ->get($url);

        if ($download->failed()) {
            @unlink($caminho);
            $download->throw();
        }

        return new ArquivoBaixado(
            caminho: $caminho,
            etag: $download->header('ETag') ?: null,
            lastModified: $download->header('Last-Modified') ?: null,
            tamanho: $this->tamanho($download),
        );
    }

    /**
     * Grava a versão importada. Só deve ser chamado depois de uma importação completa.
     */
    public function registrarImportacao(ArquivoCamara $arquivo, int $ano, ArquivoBaixado $baixado, int $linhas): void
    {
        ArquivoSincronizado::query()
            ->where('arquivo', $arquivo)
            ->where('ano', $ano)
            ->update([
                'etag' => $baixado->etag,
                'last_modified' => $baixado->lastModified,
                'tamanho' => $baixado->tamanho,
                'linhas_importadas' => $linhas,
                'importado_em' => now(),
                'updated_at' => now(),
            ]);
    }

    private function mesmaVersao(ArquivoSincronizado $registro, Response $cabecalhos): bool
    {
        if ($registro->importado_em === null) {
            return false;
        }

        $etag = $cabecalhos->header('ETag') ?: null;

        if ($etag !== null && $registro->etag !== null) {
            return $etag === $registro->etag;
        }

        return $registro->last_modified !== null
            && $registro->last_modified === ($cabecalhos->header('Last-Modified') ?: null)
            && $registro->tamanho === $this->tamanho($cabecalhos);
    }

    private function tamanho(Response $resposta): ?int
    {
        $tamanho = $resposta->header('Content-Length');

        return is_numeric($tamanho) ? (int) $tamanho : null;
    }

    private function cliente(): PendingRequest
    {
        return Http::connectTimeout(10)
            ->timeout(config('camara.timeout'))
            ->retry([1000, 5000, 15000], 0, function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429));
            }, throw: false);
    }
}
