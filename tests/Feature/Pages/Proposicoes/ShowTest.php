<?php

use App\Models\Deputado;
use App\Models\Proposicao;
use App\Models\ProposicaoAutor;
use App\Models\Tramitacao;
use App\Models\Votacao;
use App\Models\Voto;
use Livewire\Livewire;

it('returns 404 for a proposição that does not exist', function () {
    $this->get(route('proposicoes.show', 999999))->assertNotFound();
});

it('renders the summary, current status and link to the full text', function () {
    $proposicao = Proposicao::factory()->create([
        'sigla_tipo' => 'PL',
        'numero' => 2475,
        'ano' => 2025,
        'ementa' => 'Torna hediondo o crime de maus-tratos aos animais.',
        'status_descricao_situacao' => 'Aguardando Apreciação pelo Senado Federal',
        'status_sigla_orgao' => 'PLEN',
        'url_inteiro_teor' => 'https://www.camara.leg.br/proposicoesWeb/prop_mostrarintegra?codteor=123',
    ]);

    $this->get(route('proposicoes.show', $proposicao))
        ->assertOk()
        ->assertSee('<title>PL 2475/2025 · Lupa Pública</title>', escape: false)
        ->assertSee('Torna hediondo o crime de maus-tratos aos animais.')
        ->assertSee('Aguardando Apreciação pelo Senado Federal')
        ->assertSee('Plenário')
        ->assertSee('codteor=123');
});

it('links authors who are deputies to their page and lists other authors by name', function () {
    $proposicao = Proposicao::factory()->create();
    $deputado = Deputado::factory()->create(['nome' => 'Laura Carneiro']);
    ProposicaoAutor::factory()->for($proposicao)->for($deputado)->create(['nome' => 'Laura Carneiro', 'ordem_assinatura' => 1]);
    ProposicaoAutor::factory()->for($proposicao)->create(['deputado_id' => null, 'nome' => 'Senado Federal', 'tipo' => 'Órgão do Poder Legislativo', 'sigla_partido' => null, 'ordem_assinatura' => 2]);

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertSeeHtml(route('deputados.show', $deputado))
        ->assertSeeInOrder(['Laura Carneiro', 'Senado Federal', 'Órgão do Poder Legislativo']);
});

it('lists the votações newest first', function () {
    $proposicao = Proposicao::factory()->create();
    $proposicao->votacoes()->attach(Votacao::factory()->create(['data' => '2026-03-01', 'descricao' => 'Aprovado o requerimento de urgência.']));
    $proposicao->votacoes()->attach(Votacao::factory()->create(['data' => '2026-11-11', 'descricao' => 'Aprovada a redação final.']));

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertSeeInOrder(['Aprovada a redação final.', 'Aprovado o requerimento de urgência.']);
});

it('counts the votes of each party in a nominal votação', function () {
    $proposicao = Proposicao::factory()->create();
    $votacao = Votacao::factory()->create();
    $proposicao->votacoes()->attach($votacao);
    Voto::factory()->count(2)->for($votacao)->create(['sigla_partido' => 'PT', 'voto' => 'Sim']);
    Voto::factory()->for($votacao)->create(['sigla_partido' => 'PT', 'voto' => 'Obstrução']);
    Voto::factory()->for($votacao)->create(['sigla_partido' => 'PL', 'voto' => 'Não']);

    $partidos = Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->get('votosPorPartido')
        ->get($votacao->id)
        ->keyBy('sigla_partido');

    expect($partidos['PT']->sim)->toBe(2)
        ->and($partidos['PT']->outros)->toBe(1)
        ->and($partidos['PL']->nao)->toBe(1);
});

it('explains the quorum when a votação is rejected with more yes than no votes', function () {
    $proposicao = Proposicao::factory()->create(['sigla_tipo' => 'PLP']);
    $proposicao->votacoes()->attach(Votacao::factory()->create(['aprovacao' => false, 'votos_sim' => 252, 'votos_nao' => 176]));

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertSee('não alcançou o mínimo exigido');
});

it('does not explain the quorum when the no votes won', function () {
    $proposicao = Proposicao::factory()->create();
    $proposicao->votacoes()->attach(Votacao::factory()->create(['aprovacao' => false, 'votos_sim' => 22, 'votos_nao' => 362]));

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertDontSee('não alcançou o mínimo exigido');
});

it('shows how each deputy voted only after the visitor asks', function () {
    $proposicao = Proposicao::factory()->create();
    $votacao = Votacao::factory()->create();
    $proposicao->votacoes()->attach($votacao);
    Voto::factory()->for($votacao)->for(Deputado::factory()->create(['nome' => 'Adail Filho']))->create(['voto' => 'Não']);

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertDontSee('Adail Filho')
        ->call('alternarVotos', $votacao->id)
        ->assertSee('Adail Filho')
        ->call('alternarVotos', $votacao->id)
        ->assertDontSee('Adail Filho');
});

it('does not open the votes of a votação from another proposição', function () {
    $proposicao = Proposicao::factory()->create();
    $outraVotacao = Votacao::factory()->create();
    Voto::factory()->for($outraVotacao)->for(Deputado::factory()->create(['nome' => 'Fora Daqui']))->create();

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->call('alternarVotos', $outraVotacao->id)
        ->assertSet('votacaoAberta', null)
        ->assertDontSee('Fora Daqui');
});

it('tells the visitor when the proposição has not been voted yet', function () {
    $proposicao = Proposicao::factory()->create();

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertSee('Esta proposição ainda não foi votada.');
});

it('lists the yes and no votes before the other options', function () {
    $proposicao = Proposicao::factory()->create();
    $votacao = Votacao::factory()->create();
    $proposicao->votacoes()->attach($votacao);
    Voto::factory()->for($votacao)->for(Deputado::factory()->create(['nome' => 'Quem Absteve']))->create(['voto' => 'Abstenção']);
    Voto::factory()->for($votacao)->for(Deputado::factory()->create(['nome' => 'Quem Rejeitou']))->create(['voto' => 'Não']);
    Voto::factory()->for($votacao)->for(Deputado::factory()->create(['nome' => 'Quem Apoiou']))->create(['voto' => 'Sim']);

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->call('alternarVotos', $votacao->id)
        ->assertSeeInOrder(['Quem Apoiou', 'Quem Rejeitou', 'Quem Absteve']);
});

it('shows the most recent steps of the timeline first', function () {
    $proposicao = Proposicao::factory()->create(['tramitacoes_ate_sequencia' => 2]);
    Tramitacao::factory()->for($proposicao)->create(['sequencia' => 1, 'descricao_tramitacao' => 'Apresentacao do projeto']);
    Tramitacao::factory()->for($proposicao)->create(['sequencia' => 2, 'descricao_tramitacao' => 'Remessa ao Senado']);

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertSeeInOrder(['Remessa ao Senado', 'Apresentacao do projeto'])
        ->assertDontSee('Ver o histórico completo');
});

it('shows the full timeline only after the visitor asks', function () {
    $proposicao = Proposicao::factory()->create(['tramitacoes_ate_sequencia' => 10]);
    Tramitacao::factory()->for($proposicao)->create(['sequencia' => 1, 'descricao_tramitacao' => 'Primeiro passo']);
    foreach (range(2, 10) as $sequencia) {
        Tramitacao::factory()->for($proposicao)->create(['sequencia' => $sequencia, 'descricao_tramitacao' => "Passo {$sequencia}"]);
    }

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertDontSee('Primeiro passo')
        ->assertSee('Ver o histórico completo (10 passos)')
        ->toggle('historicoCompleto')
        ->assertSee('Primeiro passo');
});

it('tells the visitor when the timeline has not been loaded yet', function () {
    $proposicao = Proposicao::factory()->create(['tramitacoes_ate_sequencia' => null]);

    Livewire::test('pages::proposicoes.show', ['proposicao' => $proposicao])
        ->assertSee('A linha do tempo desta proposição ainda está sendo carregada.');
});
