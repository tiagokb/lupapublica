<?php

use App\Enums\ArquivoCamara;
use App\Jobs\SincronizarArquivoAnual;
use App\Models\ArquivoSincronizado;
use App\Models\Despesa;
use App\Models\Proposicao;
use App\Models\ProposicaoAutor;
use App\Models\Votacao;
use App\Models\Voto;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Faz a URL do arquivo responder ao HEAD com os cabeçalhos de versão e ao GET com o fixture.
 *
 * A versão é lida por referência a cada requisição, para simular a Câmara publicando um arquivo novo.
 */
function publicarArquivo(ArquivoCamara $arquivo, int $ano, string $fixture, string &$etag = '"v1"'): void
{
    $conteudo = file_get_contents(base_path("tests/Fixtures/camara/{$fixture}"));

    Http::fake([
        $arquivo->url($ano) => function (Request $request) use ($conteudo, &$etag) {
            $cabecalhos = [
                'ETag' => $etag,
                'Last-Modified' => 'Fri, 13 Nov 2026 06:57:16 GMT',
                'Content-Length' => (string) strlen($conteudo),
            ];

            return Http::response($request->method() === 'HEAD' ? '' : $conteudo, 200, $cabecalhos);
        },
    ]);
}

function downloadsFeitos(): int
{
    return Http::recorded(fn (Request $request): bool => $request->method() === 'GET')->count();
}

beforeEach(function () {
    Http::preventStrayRequests();
});

it('imports votações with their nominal vote totals', function () {
    Storage::fake('local');
    publicarArquivo(ArquivoCamara::Votacoes, 2026, 'votacoes.csv');

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votacoes, 2026));

    $nominal = Votacao::findOrFail('2557414-24');
    $simbolica = Votacao::findOrFail('2585316-23');

    expect(Votacao::count())->toBe(2)
        ->and($nominal->sigla_orgao)->toBe('PLEN')
        ->and($nominal->votos_sim)->toBeGreaterThan(0)
        ->and($nominal->data->toDateString())->toBe('2026-02-02')
        ->and($simbolica->id_evento)->toBeNull()
        ->and($simbolica->aprovacao)->toBeTrue();
});

it('imports each deputy vote once even when the file is imported twice', function () {
    Storage::fake('local');
    publicarArquivo(ArquivoCamara::Votos, 2026, 'votacoesVotos.csv');

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votos, 2026));
    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votos, 2026, forcar: true));

    $voto = Voto::query()->where('votacao_id', '2557414-24')->where('deputado_id', 220714)->sole();

    expect(Voto::count())->toBe(2)
        ->and($voto->voto)->toBe('Não')
        ->and($voto->sigla_uf)->toBe('AM');
});

it('creates partial proposições for votações on proposições not imported yet', function () {
    Storage::fake('local');
    publicarArquivo(ArquivoCamara::VotacoesProposicoes, 2026, 'votacoesProposicoes.csv');

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::VotacoesProposicoes, 2026));

    $antiga = Proposicao::findOrFail(104333);

    expect($antiga->identificacao())->toBe('PL 11/2003')
        ->and($antiga->sincronizada_em)->toBeNull()
        ->and(DB::table('votacao_proposicao')->where('votacao_id', '104333-87')->where('proposicao_id', 104333)->exists())->toBeTrue();
});

it('keeps the complete data of a proposição that already exists when linking a votação', function () {
    Storage::fake('local');
    $existente = Proposicao::factory()->create(['id' => 104333, 'ementa' => 'Ementa completa']);
    publicarArquivo(ArquivoCamara::VotacoesProposicoes, 2026, 'votacoesProposicoes.csv');

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::VotacoesProposicoes, 2026));

    expect($existente->fresh()->ementa)->toBe('Ementa completa')
        ->and($existente->fresh()->sincronizada_em)->not->toBeNull();
});

it('imports proposições with their latest status and completes partial records', function () {
    Storage::fake('local');
    Proposicao::factory()->create(['id' => 281460, 'sigla_tipo' => 'PL', 'numero' => 1051, 'ano' => 2026, 'ementa' => null, 'sincronizada_em' => null]);
    publicarArquivo(ArquivoCamara::Proposicoes, 2026, 'proposicoes.csv');

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Proposicoes, 2026));

    $proposicao = Proposicao::findOrFail(281460);

    expect(Proposicao::count())->toBe(1)
        ->and($proposicao->ementa)->toStartWith('Altera o Decreto-Lei nº 667')
        ->and($proposicao->status_descricao_situacao)->toBe('Aguardando Apreciação pelo Senado Federal')
        ->and($proposicao->status_sequencia)->toBe(150)
        ->and($proposicao->url_inteiro_teor)->toStartWith('https://www.camara.leg.br/proposicoesWeb/')
        ->and($proposicao->sincronizada_em)->not->toBeNull();
});

it('imports proposição authors without duplicating them on reimport', function () {
    Storage::fake('local');
    publicarArquivo(ArquivoCamara::Autores, 2026, 'proposicoesAutores.csv');

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Autores, 2026));
    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Autores, 2026, forcar: true));

    $autor = ProposicaoAutor::query()->where('proposicao_id', 2653544)->sole();

    expect(ProposicaoAutor::count())->toBe(2)
        ->and($autor->deputado_id)->toBe(74856)
        ->and($autor->nome)->toBe('Laura Carneiro')
        ->and($autor->proponente)->toBeTrue();
});

it('replaces the expenses of the imported year and keeps other years', function () {
    Storage::fake('local');
    Despesa::factory()->count(5)->create(['ano' => 2026]);
    $outroAno = Despesa::factory()->create(['ano' => 2025]);
    publicarArquivo(ArquivoCamara::Despesas, 2026, 'Ano-2026.csv.zip');

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Despesas, 2026));

    expect(Despesa::query()->where('ano', 2026)->count())->toBe(3)
        ->and(Despesa::query()->where('ano', 2026)->whereNull('deputado_id')->count())->toBe(1)
        ->and(Despesa::query()->where('ano', 2026)->sum('valor_liquido'))->toBeGreaterThan(0)
        ->and($outroAno->fresh())->not->toBeNull();
});

it('records the imported version of the file', function () {
    Storage::fake('local');
    $versao = '"abc"';
    publicarArquivo(ArquivoCamara::Votacoes, 2026, 'votacoes.csv', $versao);

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votacoes, 2026));

    $registro = ArquivoSincronizado::query()->where('arquivo', ArquivoCamara::Votacoes)->where('ano', 2026)->sole();

    expect($registro->etag)->toBe('"abc"')
        ->and($registro->linhas_importadas)->toBe(2)
        ->and($registro->importado_em)->not->toBeNull()
        ->and(Storage::disk('local')->allFiles('camara'))->toBe([]);
});

it('does not download a file whose version did not change', function () {
    Storage::fake('local');
    publicarArquivo(ArquivoCamara::Votacoes, 2026, 'votacoes.csv');

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votacoes, 2026));
    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votacoes, 2026));

    expect(downloadsFeitos())->toBe(1);
});

it('downloads the file again when its version changes', function () {
    Storage::fake('local');
    $versao = '"v1"';
    publicarArquivo(ArquivoCamara::Votacoes, 2026, 'votacoes.csv', $versao);
    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votacoes, 2026));

    $versao = '"v2"';
    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votacoes, 2026));

    expect(downloadsFeitos())->toBe(2)
        ->and(ArquivoSincronizado::sole()->etag)->toBe('"v2"');
});

it('skips a year whose file has not been published yet', function () {
    Storage::fake('local');
    Http::fake([ArquivoCamara::Votacoes->url(2026) => Http::response('', 404)]);

    dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Votacoes, 2026));

    expect(Votacao::count())->toBe(0)
        ->and(downloadsFeitos())->toBe(0);
});

it('does not record the version when the import fails so the next run retries', function () {
    Storage::fake('local');
    Http::fake([
        ArquivoCamara::Despesas->url(2026) => Http::response('isto não é um zip', 200, ['ETag' => '"v1"']),
    ]);

    expect(fn () => dispatch_sync(new SincronizarArquivoAnual(ArquivoCamara::Despesas, 2026)))
        ->toThrow(RuntimeException::class);

    expect(ArquivoSincronizado::sole()->importado_em)->toBeNull()
        ->and(Storage::disk('local')->allFiles('camara'))->toBe([]);
});
