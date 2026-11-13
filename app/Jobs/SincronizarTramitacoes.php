<?php

namespace App\Jobs;

use App\Models\Proposicao;
use App\Models\Tramitacao;
use App\Services\Camara\CamaraApi;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Baixa a linha do tempo das proposições principais (PL, PEC...) que mudaram
 * desde a última vez, das movimentadas mais recentemente para as mais antigas.
 *
 * A falha numa proposição é reportada e não interrompe as demais; ela volta a
 * ser tentada na próxima execução, porque continua desatualizada.
 */
class SincronizarTramitacoes implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 1200;

    public int $uniqueFor = 3600;

    public function handle(CamaraApi $api): void
    {
        Proposicao::query()
            ->principais()
            ->comTramitacaoDesatualizada()
            ->orderByRaw('status_data_hora desc nulls last')
            ->orderByDesc('id')
            ->limit(config('camara.tramitacoes_por_execucao'))
            ->get()
            ->each(function (Proposicao $proposicao) use ($api): void {
                try {
                    $this->sincronizar($proposicao, $api);
                } catch (Throwable $exception) {
                    report($exception);
                }
            });
    }

    private function sincronizar(Proposicao $proposicao, CamaraApi $api): void
    {
        $tramitacoes = $api->tramitacoesDaProposicao($proposicao->id) ?? [];
        $agora = now();

        $registros = collect($tramitacoes)
            ->map(fn (array $passo): array => [
                'proposicao_id' => $proposicao->id,
                'sequencia' => (int) $passo['sequencia'],
                'data_hora' => ($passo['dataHora'] ?? null) ?: null,
                'sigla_orgao' => ($passo['siglaOrgao'] ?? null) ?: null,
                'descricao_tramitacao' => ($passo['descricaoTramitacao'] ?? null) ?: null,
                'descricao_situacao' => ($passo['descricaoSituacao'] ?? null) ?: null,
                'despacho' => ($passo['despacho'] ?? null) ?: null,
                'regime' => ($passo['regime'] ?? null) ?: null,
                'url' => ($passo['url'] ?? null) ?: null,
                'created_at' => $agora,
                'updated_at' => $agora,
            ])
            ->keyBy('sequencia')
            ->values();

        DB::transaction(function () use ($proposicao, $registros): void {
            Tramitacao::query()->whereBelongsTo($proposicao)->delete();

            $registros->chunk(500)->each(fn ($lote) => Tramitacao::query()->insert($lote->all()));

            $proposicao->forceFill([
                'tramitacoes_ate_sequencia' => max((int) $registros->max('sequencia'), (int) $proposicao->status_sequencia),
            ])->save();
        });
    }
}
