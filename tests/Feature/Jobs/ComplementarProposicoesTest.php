<?php

use App\Jobs\ComplementarProposicoes;
use App\Models\Proposicao;
use App\Models\Votacao;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * @return array<string, mixed>
 */
function proposicaoDaApi(int $id): array
{
    return [
        'id' => $id,
        'siglaTipo' => 'PL',
        'numero' => 11,
        'ano' => 2003,
        'descricaoTipo' => 'Projeto de Lei',
        'ementa' => 'Proíbe a veiculação de peças publicitárias com imagens sexuais.',
        'ementaDetalhada' => '',
        'keywords' => 'publicidade',
        'dataApresentacao' => '2003-02-18T15:20',
        'urlInteiroTeor' => 'https://www.camara.leg.br/proposicoesWeb/prop_mostrarintegra?codteor=1',
        'statusProposicao' => [
            'dataHora' => '2026-05-13T16:00',
            'siglaOrgao' => 'PLEN',
            'regime' => 'Urgência',
            'descricaoTramitacao' => 'Votação',
            'descricaoSituacao' => 'Aguardando Apreciação pelo Senado Federal',
            'despacho' => 'Aprovado o Parecer.',
            'apreciacao' => 'Proposição Sujeita à Apreciação do Plenário',
        ],
    ];
}

it('completes partial proposições with the API details', function () {
    Http::preventStrayRequests();
    config(['camara.ano_inicial' => 2023]);
    $parcial = Proposicao::factory()->create(['id' => 104333, 'ementa' => null, 'url_inteiro_teor' => null, 'sincronizada_em' => null]);
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/proposicoes/104333/autores*' => Http::response(['dados' => [], 'links' => []]),
        'dadosabertos.camara.leg.br/api/v2/proposicoes/104333' => Http::response(['dados' => proposicaoDaApi(104333)]),
    ]);

    dispatch_sync(new ComplementarProposicoes);

    $parcial->refresh();

    expect($parcial->identificacao())->toBe('PL 11/2003')
        ->and($parcial->status_descricao_situacao)->toBe('Aguardando Apreciação pelo Senado Federal')
        ->and($parcial->url_inteiro_teor)->toEndWith('codteor=1')
        ->and($parcial->ementa_detalhada)->toBeNull()
        ->and($parcial->sincronizada_em)->not->toBeNull();
});

it('marks a proposição missing from the API as synchronized so it is not requested forever', function () {
    Http::preventStrayRequests();
    $parcial = Proposicao::factory()->create(['id' => 999, 'sincronizada_em' => null]);
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/proposicoes/999' => Http::response(['title' => 'Not Found'], 404),
    ]);

    dispatch_sync(new ComplementarProposicoes);

    expect($parcial->fresh()->sincronizada_em)->not->toBeNull();
});

it('refreshes an old proposição voted after its last synchronization', function () {
    Http::preventStrayRequests();
    config(['camara.ano_inicial' => 2023]);
    $antiga = Proposicao::factory()->create(['id' => 104333, 'ano' => 2003, 'sincronizada_em' => '2026-01-10 10:00:00']);
    $antiga->votacoes()->attach(Votacao::factory()->create(['data' => '2026-05-13']));
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/proposicoes/104333/autores*' => Http::response(['dados' => [], 'links' => []]),
        'dadosabertos.camara.leg.br/api/v2/proposicoes/104333' => Http::response(['dados' => proposicaoDaApi(104333)]),
    ]);

    dispatch_sync(new ComplementarProposicoes);

    expect($antiga->fresh()->status_descricao_tramitacao)->toBe('Votação');
});

it('does not request proposições that are already up to date', function () {
    Http::preventStrayRequests();
    config(['camara.ano_inicial' => 2023]);
    $antiga = Proposicao::factory()->create(['ano' => 2003, 'sincronizada_em' => '2026-06-01 10:00:00']);
    $antiga->votacoes()->attach(Votacao::factory()->create(['data' => '2026-05-13']));
    $recente = Proposicao::factory()->create(['ano' => 2025, 'sincronizada_em' => '2026-01-01 10:00:00']);

    dispatch_sync(new ComplementarProposicoes);

    expect($antiga->fresh()->sincronizada_em->toDateTimeString())->toBe('2026-06-01 10:00:00')
        ->and($recente->fresh()->sincronizada_em->toDateTimeString())->toBe('2026-01-01 10:00:00');
});

it('requests at most the configured number of proposições per run', function () {
    Http::preventStrayRequests();
    config(['camara.proposicoes_por_complemento' => 2]);
    Proposicao::factory()->count(3)->create(['sincronizada_em' => null]);
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/proposicoes/*/autores*' => Http::response(['dados' => [], 'links' => []]),
        'dadosabertos.camara.leg.br/api/v2/proposicoes/*' => fn (Request $request) => Http::response([
            'dados' => proposicaoDaApi((int) basename($request->url())),
        ]),
    ]);

    dispatch_sync(new ComplementarProposicoes);

    expect(Http::recorded(fn (Request $request): bool => ! str_contains($request->url(), '/autores')))->toHaveCount(2);
    expect(Proposicao::query()->whereNull('sincronizada_em')->count())->toBe(1);
});

it('stores the authors of a completed proposição and links deputies by id', function () {
    Http::preventStrayRequests();
    $parcial = Proposicao::factory()->create(['id' => 2196833, 'sincronizada_em' => null]);
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/proposicoes/2196833/autores*' => Http::response([
            'dados' => [
                ['uri' => 'https://dadosabertos.camara.leg.br/api/v2/deputados/178975', 'nome' => 'Baleia Rossi', 'tipo' => 'Deputado(a)', 'ordemAssinatura' => 1, 'proponente' => 1],
                ['uri' => 'https://dadosabertos.camara.leg.br/api/v2/orgaos/78', 'nome' => 'Senado Federal', 'tipo' => 'Órgão do Poder Legislativo', 'ordemAssinatura' => 2, 'proponente' => 0],
            ],
            'links' => [],
        ]),
        'dadosabertos.camara.leg.br/api/v2/proposicoes/2196833' => Http::response(['dados' => proposicaoDaApi(2196833)]),
    ]);

    dispatch_sync(new ComplementarProposicoes);

    $autores = $parcial->autores()->orderBy('ordem_assinatura')->get();

    expect($autores)->toHaveCount(2)
        ->and($autores[0]->deputado_id)->toBe(178975)
        ->and($autores[0]->proponente)->toBeTrue()
        ->and($autores[1]->deputado_id)->toBeNull()
        ->and($autores[1]->nome)->toBe('Senado Federal');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://dadosabertos.camara.leg.br/api/v2/proposicoes/2196833/autores');
});
