<?php

namespace App\Jobs;

use App\Models\Proposicao;
use App\Services\Camara\CamaraApi;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Busca na API os dados completos das proposições pendentes (ver o escopo
 * `pendentesDeComplemento`), em lotes limitados para não sobrecarregar a API.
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
                    'status_sigla_orgao' => $status['siglaOrgao'] ?? null,
                    'status_regime' => $status['regime'] ?? null,
                    'status_descricao_tramitacao' => $status['descricaoTramitacao'] ?? null,
                    'status_descricao_situacao' => $status['descricaoSituacao'] ?? null,
                    'status_despacho' => $status['despacho'] ?? null,
                    'status_apreciacao' => $status['apreciacao'] ?? null,
                    'sincronizada_em' => now(),
                ])->save();
            });
    }
}
