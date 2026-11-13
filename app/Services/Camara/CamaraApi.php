<?php

namespace App\Services\Camara;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;
use UnexpectedValueException;

/**
 * Cliente da API REST de Dados Abertos da Câmara (somente leitura).
 */
class CamaraApi
{
    /**
     * Deputados em exercício hoje.
     *
     * @return list<array<string, mixed>>
     */
    public function deputadosEmExercicio(): array
    {
        return $this->todasAsPaginas('/deputados', ['ordem' => 'ASC', 'ordenarPor' => 'nome']);
    }

    /**
     * Todos os deputados que exerceram mandato na legislatura, inclusive suplentes e afastados.
     *
     * @return list<array<string, mixed>>
     */
    public function deputadosDaLegislatura(int $idLegislatura): array
    {
        return $this->todasAsPaginas('/deputados', [
            'idLegislatura' => $idLegislatura,
            'ordem' => 'ASC',
            'ordenarPor' => 'nome',
        ]);
    }

    /**
     * Partidos com deputados em exercício.
     *
     * @return list<array<string, mixed>>
     */
    public function partidos(): array
    {
        return $this->todasAsPaginas('/partidos', ['ordem' => 'ASC', 'ordenarPor' => 'sigla']);
    }

    /**
     * Detalhes de uma proposição, ou null se ela não existir na API.
     *
     * @return array<string, mixed>|null
     */
    public function proposicao(int $id): ?array
    {
        $resposta = $this->cliente()->get("/proposicoes/{$id}");

        if ($resposta->notFound()) {
            return null;
        }

        return $resposta->throw()->json('dados');
    }

    /**
     * Autores de uma proposição, na ordem de assinatura.
     *
     * Este endpoint não é paginado e rejeita o parâmetro `itens` (HTTP 400).
     *
     * @return list<array<string, mixed>>
     */
    public function autoresDaProposicao(int $id): array
    {
        $dados = $this->cliente()->get("/proposicoes/{$id}/autores")->throw()->json('dados');

        if (! is_array($dados) || ! array_is_list($dados)) {
            throw new UnexpectedValueException("Resposta inesperada da API da Câmara para os autores da proposição {$id}.");
        }

        return $dados;
    }

    /**
     * Histórico completo de tramitação de uma proposição, do primeiro ao último passo.
     *
     * Este endpoint não é paginado e rejeita o parâmetro `itens` (HTTP 400).
     * Retorna null se a proposição não existir na API.
     *
     * @return list<array<string, mixed>>|null
     */
    public function tramitacoesDaProposicao(int $id): ?array
    {
        $resposta = $this->cliente()->get("/proposicoes/{$id}/tramitacoes");

        if ($resposta->notFound()) {
            return null;
        }

        $dados = $resposta->throw()->json('dados');

        if (! is_array($dados) || ! array_is_list($dados)) {
            throw new UnexpectedValueException("Resposta inesperada da API da Câmara para as tramitações da proposição {$id}.");
        }

        return $dados;
    }

    /**
     * Percorre a paginação seguindo o link "next" devolvido pela API.
     *
     * @param  array<string, mixed>  $parametros
     * @return list<array<string, mixed>>
     */
    private function todasAsPaginas(string $caminho, array $parametros): array
    {
        $itens = [];
        $resposta = $this->cliente()->get($caminho, [...$parametros, 'itens' => 1000])->throw();

        while (true) {
            $dados = $resposta->json('dados');

            if (! is_array($dados) || ! array_is_list($dados)) {
                throw new UnexpectedValueException("Resposta inesperada da API da Câmara em {$caminho}: \"dados\" não é uma lista.");
            }

            array_push($itens, ...$dados);

            $proxima = $this->proximaPagina($resposta);

            if ($proxima === null) {
                return $itens;
            }

            $resposta = $this->cliente()->get($proxima)->throw();
        }
    }

    private function proximaPagina(Response $resposta): ?string
    {
        $links = $resposta->json('links');

        if (! is_array($links)) {
            return null;
        }

        foreach ($links as $link) {
            if (is_array($link) && ($link['rel'] ?? null) === 'next' && is_string($link['href'] ?? null)) {
                return $link['href'];
            }
        }

        return null;
    }

    private function cliente(): PendingRequest
    {
        return Http::baseUrl(config('camara.api_url'))
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(config('camara.timeout'))
            ->retry([1000, 5000, 15000], 0, function (Throwable $exception): bool {
                return $exception instanceof ConnectionException
                    || ($exception instanceof RequestException
                        && ($exception->response->serverError() || $exception->response->status() === 429));
            }, throw: false);
    }
}
