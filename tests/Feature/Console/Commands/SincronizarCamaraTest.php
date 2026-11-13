<?php

use App\Enums\ArquivoCamara;
use App\Jobs\ComplementarProposicoes;
use App\Jobs\SincronizarArquivoAnual;
use App\Jobs\SincronizarDeputados;
use App\Jobs\SincronizarPartidos;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

it('queues the registries and one job per file and year since the configured start', function () {
    $this->travelTo('2026-11-13 08:00:00');
    config(['camara.ano_inicial' => 2025]);
    Queue::fake([SincronizarPartidos::class, SincronizarDeputados::class, SincronizarArquivoAnual::class, ComplementarProposicoes::class]);

    $this->artisan('camara:sincronizar')->assertSuccessful();

    Queue::assertPushed(SincronizarPartidos::class, 1);
    Queue::assertPushed(SincronizarDeputados::class, 1);
    Queue::assertPushed(SincronizarArquivoAnual::class, count(ArquivoCamara::cases()) * 2);
    Queue::assertPushed(SincronizarArquivoAnual::class, fn (SincronizarArquivoAnual $job): bool => $job->arquivo === ArquivoCamara::Despesas && $job->ano === 2025 && ! $job->forcar);
    Queue::assertNotPushed(ComplementarProposicoes::class);
});

it('queues only the requested files and years', function () {
    $this->travelTo('2026-11-13 08:00:00');
    Queue::fake([SincronizarArquivoAnual::class]);

    $this->artisan('camara:sincronizar', ['--arquivo' => ['votacoesVotos'], '--ano' => ['2024'], '--forcar' => true])
        ->assertSuccessful();

    Queue::assertPushed(SincronizarArquivoAnual::class, 1);
    Queue::assertPushed(SincronizarArquivoAnual::class, fn (SincronizarArquivoAnual $job): bool => $job->arquivo === ArquivoCamara::Votos && $job->ano === 2024 && $job->forcar);
});

it('rejects an unknown file name', function () {
    Queue::fake([SincronizarArquivoAnual::class]);

    $this->artisan('camara:sincronizar', ['--arquivo' => ['emendas']])
        ->expectsOutputToContain('Arquivo desconhecido: emendas')
        ->assertFailed();

    Queue::assertNotPushed(SincronizarArquivoAnual::class);
});

it('rejects a year in the future', function () {
    $this->travelTo('2026-11-13 08:00:00');
    Queue::fake([SincronizarArquivoAnual::class]);

    $this->artisan('camara:sincronizar', ['--ano' => ['2027']])
        ->expectsOutputToContain('Ano inválido: 2027')
        ->assertFailed();

    Queue::assertNotPushed(SincronizarArquivoAnual::class);
});

it('keeps running the remaining tasks when one fails in immediate mode and exits with failure', function () {
    $this->travelTo('2026-11-13 08:00:00');
    Http::preventStrayRequests();
    Storage::fake('local');
    Http::fake([
        'dadosabertos.camara.leg.br/api/v2/partidos*' => Http::response(['dados' => [], 'links' => []]),
        'dadosabertos.camara.leg.br/api/v2/deputados*' => Http::response(['erro' => 'indisponível'], 400),
        ArquivoCamara::Votacoes->url(2026) => Http::response('', 404),
    ]);

    $this->artisan('camara:sincronizar', ['--ano' => ['2026'], '--arquivo' => ['votacoes'], '--agora' => true])
        ->expectsOutputToContain('falhou SincronizarDeputados')
        ->expectsOutputToContain('ok     votacoes 2026')
        ->assertFailed();
});
