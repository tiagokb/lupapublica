<?php

use App\Jobs\SincronizarDeputados;
use App\Models\Deputado;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

/**
 * @return array<string, mixed>
 */
function deputadoDaApi(int $id, string $nome, string $partido = 'PT'): array
{
    return [
        'id' => $id,
        'nome' => $nome,
        'siglaPartido' => $partido,
        'siglaUf' => 'SP',
        'idLegislatura' => 57,
        'urlFoto' => "https://www.camara.leg.br/internet/deputado/bandep/{$id}.jpg",
        'email' => "dep.{$id}@camara.leg.br",
    ];
}

it('stores every deputy of the current legislature and flags who is in office', function () {
    Http::preventStrayRequests();
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/deputados*' => fn (Request $request) => Http::response([
            'dados' => isset($request['idLegislatura'])
                ? [deputadoDaApi(1, 'Titular'), deputadoDaApi(2, 'Suplente que saiu')]
                : [deputadoDaApi(1, 'Titular')],
            'links' => [],
        ]),
    ]);

    dispatch_sync(new SincronizarDeputados);

    expect(Deputado::count())->toBe(2)
        ->and(Deputado::findOrFail(1)->em_exercicio)->toBeTrue()
        ->and(Deputado::findOrFail(2)->em_exercicio)->toBeFalse()
        ->and(Deputado::findOrFail(1)->id_legislatura)->toBe(57);

    Http::assertSent(fn (Request $request): bool => ($request['idLegislatura'] ?? null) == 57);
});

it('updates the party of a deputy who switched parties', function () {
    Http::preventStrayRequests();
    Deputado::factory()->create(['id' => 1, 'sigla_partido' => 'PL']);
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/deputados*' => Http::response([
            'dados' => [deputadoDaApi(1, 'Titular', 'MDB')],
            'links' => [],
        ]),
    ]);

    dispatch_sync(new SincronizarDeputados);

    expect(Deputado::findOrFail(1)->sigla_partido)->toBe('MDB');
});

it('uses the current party of a deputy listed more than once in the legislature', function () {
    Http::preventStrayRequests();
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/deputados*' => fn (Request $request) => Http::response([
            'dados' => isset($request['idLegislatura'])
                ? [deputadoDaApi(1, 'Titular', 'MDB'), deputadoDaApi(1, 'Titular', 'REPUBLICANOS')]
                : [deputadoDaApi(1, 'Titular', 'MDB')],
            'links' => [],
        ]),
    ]);

    dispatch_sync(new SincronizarDeputados);

    expect(Deputado::count())->toBe(1)
        ->and(Deputado::findOrFail(1)->sigla_partido)->toBe('MDB')
        ->and(Deputado::findOrFail(1)->em_exercicio)->toBeTrue();
});

it('clears the in-office flag of deputies from a previous legislature', function () {
    Http::preventStrayRequests();
    $antigo = Deputado::factory()->create(['id_legislatura' => 56, 'em_exercicio' => true]);
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/deputados*' => Http::response([
            'dados' => [deputadoDaApi(1, 'Titular')],
            'links' => [],
        ]),
    ]);

    dispatch_sync(new SincronizarDeputados);

    expect($antigo->fresh()->em_exercicio)->toBeFalse();
});

it('follows the next page link returned by the API', function () {
    Http::preventStrayRequests();
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/deputados?*pagina=2*' => Http::response([
            'dados' => [deputadoDaApi(2, 'Segunda página')],
            'links' => [],
        ]),
        'dadosabertos.camara.leg.br/api/v2/deputados*' => Http::response([
            'dados' => [deputadoDaApi(1, 'Primeira página')],
            'links' => [['rel' => 'next', 'href' => 'https://dadosabertos.camara.leg.br/api/v2/deputados?pagina=2&itens=1000']],
        ]),
    ]);

    dispatch_sync(new SincronizarDeputados);

    expect(Deputado::query()->orderBy('id')->pluck('id')->all())->toBe([1, 2]);
});
