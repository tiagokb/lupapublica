<?php

use App\Jobs\SincronizarTramitacoes;
use App\Models\Proposicao;
use App\Models\Tramitacao;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * @return array<string, mixed>
 */
function passoDaApi(int $sequencia, string $descricao, string $dataHora = '2026-01-22T00:00'): array
{
    return [
        'dataHora' => $dataHora,
        'sequencia' => $sequencia,
        'siglaOrgao' => 'PLEN',
        'descricaoTramitacao' => $descricao,
        'descricaoSituacao' => 'Aguardando Apreciação pelo Senado Federal',
        'despacho' => "Despacho do passo {$sequencia}",
        'regime' => 'Urgência (Art. 155, RICD)',
        'url' => "https://www.camara.leg.br/proposicoesWeb/prop_mostrarintegra?codteor={$sequencia}",
    ];
}

it('stores the full timeline of a proposição that was never synchronized', function () {
    Http::preventStrayRequests();
    $proposicao = Proposicao::factory()->create(['id' => 2438459, 'status_sequencia' => 2, 'tramitacoes_ate_sequencia' => null]);
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/proposicoes/2438459/tramitacoes' => Http::response([
            'dados' => [passoDaApi(1, 'Apresentação de Proposição'), passoDaApi(2, 'Remessa ao Senado Federal')],
            'links' => [],
        ]),
    ]);

    dispatch_sync(new SincronizarTramitacoes);

    expect($proposicao->tramitacoes()->orderBy('sequencia')->pluck('descricao_tramitacao')->all())
        ->toBe(['Apresentação de Proposição', 'Remessa ao Senado Federal'])
        ->and($proposicao->fresh()->tramitacoes_ate_sequencia)->toBe(2);

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://dadosabertos.camara.leg.br/api/v2/proposicoes/2438459/tramitacoes');
});

it('replaces the stored timeline when the Câmara reports a newer step', function () {
    Http::preventStrayRequests();
    $proposicao = Proposicao::factory()->create(['status_sequencia' => 3, 'tramitacoes_ate_sequencia' => 1]);
    Tramitacao::factory()->for($proposicao)->create(['sequencia' => 1, 'descricao_tramitacao' => 'Versão antiga']);
    Http::fake([
        "dadosabertos.camara.leg.br/api/v2/proposicoes/{$proposicao->id}/tramitacoes" => Http::response([
            'dados' => [passoDaApi(1, 'Apresentação'), passoDaApi(2, 'Parecer'), passoDaApi(3, 'Votação')],
            'links' => [],
        ]),
    ]);

    dispatch_sync(new SincronizarTramitacoes);

    expect($proposicao->tramitacoes()->count())->toBe(3)
        ->and($proposicao->tramitacoes()->where('descricao_tramitacao', 'Versão antiga')->exists())->toBeFalse()
        ->and($proposicao->fresh()->tramitacoes_ate_sequencia)->toBe(3);
});

it('does not request proposições whose timeline is up to date or that are routine requests', function () {
    Http::preventStrayRequests();
    $emDia = Proposicao::factory()->create(['status_sequencia' => 5, 'tramitacoes_ate_sequencia' => 5]);
    $requerimento = Proposicao::factory()->create(['sigla_tipo' => 'REQ', 'tramitacoes_ate_sequencia' => null]);

    dispatch_sync(new SincronizarTramitacoes);

    expect($emDia->fresh()->tramitacoes_ate_sequencia)->toBe(5)
        ->and($requerimento->fresh()->tramitacoes_ate_sequencia)->toBeNull();
});

it('marks a proposição missing from the API as synchronized with an empty timeline', function () {
    Http::preventStrayRequests();
    $proposicao = Proposicao::factory()->create(['status_sequencia' => null, 'tramitacoes_ate_sequencia' => null]);
    Http::fake([
        "dadosabertos.camara.leg.br/api/v2/proposicoes/{$proposicao->id}/tramitacoes" => Http::response(['title' => 'Not Found'], 404),
    ]);

    dispatch_sync(new SincronizarTramitacoes);

    expect($proposicao->fresh()->tramitacoes_ate_sequencia)->toBe(0);
});

it('keeps going when one proposição fails and retries it on the next run', function () {
    Http::preventStrayRequests();
    $falha = Proposicao::factory()->create(['status_data_hora' => '2026-11-10 10:00:00', 'tramitacoes_ate_sequencia' => null]);
    $sucesso = Proposicao::factory()->create(['status_data_hora' => '2026-11-01 10:00:00', 'tramitacoes_ate_sequencia' => null]);
    Http::fake([
        "dadosabertos.camara.leg.br/api/v2/proposicoes/{$falha->id}/tramitacoes" => Http::response(['erro' => 'inválido'], 400),
        "dadosabertos.camara.leg.br/api/v2/proposicoes/{$sucesso->id}/tramitacoes" => Http::response(['dados' => [passoDaApi(1, 'Apresentação')], 'links' => []]),
    ]);

    dispatch_sync(new SincronizarTramitacoes);

    expect($falha->fresh()->tramitacoes_ate_sequencia)->toBeNull()
        ->and($sucesso->fresh()->tramitacoes_ate_sequencia)->toBe(1);
});

it('processes the most recently moved proposições first and respects the per-run limit', function () {
    Http::preventStrayRequests();
    config(['camara.tramitacoes_por_execucao' => 1]);
    $antiga = Proposicao::factory()->create(['status_data_hora' => '2020-01-01 10:00:00', 'tramitacoes_ate_sequencia' => null]);
    $recente = Proposicao::factory()->create(['status_data_hora' => '2026-11-10 10:00:00', 'tramitacoes_ate_sequencia' => null]);
    Http::fake([
        "dadosabertos.camara.leg.br/api/v2/proposicoes/{$recente->id}/tramitacoes" => Http::response(['dados' => [passoDaApi(1, 'Apresentação')], 'links' => []]),
    ]);

    dispatch_sync(new SincronizarTramitacoes);

    expect($recente->fresh()->tramitacoes_ate_sequencia)->toBe(1)
        ->and($antiga->fresh()->tramitacoes_ate_sequencia)->toBeNull();
});
