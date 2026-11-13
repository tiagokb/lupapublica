<?php

namespace App\Jobs;

use App\Models\Proposicao;
use App\Models\ProposicaoAutor;
use App\Services\Camara\CamaraApi;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Busca na API os dados completos e os autores das proposições pendentes (ver o
 * escopo `pendentesDeComplemento`), em lotes limitados para não sobrecarregar a API.
 *
 * Essas proposições são anteriores aos arquivos anuais importados, então os
 * autores delas também não vêm de arquivo nenhum.
 */
class ComplementarProposicoes implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public int $timeout = 1200;

    public function handle(CamaraApi $api): void
    {
        Proposicao::query()
            ->pendentesDeComplemento(config('camara.ano_inicial'))
            ->orderBy('id')
            ->limit(config('camara.proposicoes_por_complemento'))
            ->get()
            ->each(function (Proposicao $proposicao) use ($api): void {
                $dados = $api->proposicao($proposicao->id);

                if ($dados === null) {
                    $proposicao->forceFill(['sincronizada_em' => now()])->save();

                    return;
                }

                $status = $dados['statusProposicao'] ?? [];

                $proposicao->forceFill([
                    'sigla_tipo' => $dados['siglaTipo'],
                    'numero' => (int) $dados['numero'],
                    'ano' => (int) $dados['ano'],
                    'descricao_tipo' => $dados['descricaoTipo'] ?: null,
                    'ementa' => $dados['ementa'] ?: null,
                    'ementa_detalhada' => $dados['ementaDetalhada'] ?: null,
                    'keywords' => $dados['keywords'] ?: null,
                    'data_apresentacao' => $dados['dataApresentacao'] ?: null,
                    'url_inteiro_teor' => $dados['urlInteiroTeor'] ?: null,
                    'status_data_hora' => $status['dataHora'] ?? null,
                    'status_sequencia' => isset($status['sequencia']) ? (int) $status['sequencia'] : null,
                    'status_sigla_orgao' => $status['siglaOrgao'] ?? null,
                    'status_regime' => $status['regime'] ?? null,
                    'status_descricao_tramitacao' => $status['descricaoTramitacao'] ?? null,
                    'status_descricao_situacao' => $status['descricaoSituacao'] ?? null,
                    'status_despacho' => $status['despacho'] ?? null,
                    'status_apreciacao' => $status['apreciacao'] ?? null,
                    'sincronizada_em' => now(),
                ])->save();

                $this->gravarAutores($proposicao, $api->autoresDaProposicao($proposicao->id));
            });
    }

    /**
     * @param  list<array<string, mixed>>  $autores
     */
    private function gravarAutores(Proposicao $proposicao, array $autores): void
    {
        $registros = collect($autores)
            ->map(fn (array $autor): array => [
                'proposicao_id' => $proposicao->id,
                'ordem_assinatura' => (int) ($autor['ordemAssinatura'] ?? 0),
                'deputado_id' => preg_match('#/deputados/(\d+)$#', (string) ($autor['uri'] ?? ''), $id) ? (int) $id[1] : null,
                'nome' => (string) ($autor['nome'] ?? ''),
                'tipo' => ($autor['tipo'] ?? null) ?: null,
                'proponente' => (bool) ($autor['proponente'] ?? false),
            ])
            ->keyBy('ordem_assinatura')
            ->values()
            ->all();

        if ($registros !== []) {
            ProposicaoAutor::upsert($registros, uniqueBy: ['proposicao_id', 'ordem_assinatura'], update: [
                'deputado_id', 'nome', 'tipo', 'proponente',
            ]);
        }
    }
}
