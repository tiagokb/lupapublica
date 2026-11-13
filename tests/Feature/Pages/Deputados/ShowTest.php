<?php

use App\Models\Deputado;
use App\Models\Despesa;
use App\Models\Proposicao;
use App\Models\ProposicaoAutor;
use App\Models\Votacao;
use App\Models\Voto;
use Livewire\Livewire;

it('returns 404 for a deputy that does not exist', function () {
    $this->get(route('deputados.show', 999999))->assertNotFound();
});

it('renders the deputy profile', function () {
    $deputado = Deputado::factory()->create(['nome' => 'Tabata Amaral', 'sigla_partido' => 'PSB', 'sigla_uf' => 'SP']);

    $this->get(route('deputados.show', $deputado))
        ->assertOk()
        ->assertSee('Tabata Amaral')
        ->assertSee('PSB')
        ->assertSee('<title>Tabata Amaral (PSB-SP) · Lupa Pública</title>', escape: false);
});

it('shows how the deputy voted and on which bill', function () {
    $deputado = Deputado::factory()->create();
    $votacao = Votacao::factory()->create(['aprovacao' => false, 'votos_sim' => 22, 'votos_nao' => 362]);
    $votacao->proposicoes()->attach(Proposicao::factory()->create(['sigla_tipo' => 'PL', 'numero' => 2475, 'ano' => 2025]));
    Voto::factory()->for($deputado)->for($votacao)->create(['voto' => 'Não']);

    Livewire::test('pages::deputados.show', ['deputado' => $deputado])
        ->assertSee('PL 2475/2025')
        ->assertSee('Rejeitada')
        ->assertSee('22 sim × 362 não');
});

it('lists the most recent votes first', function () {
    $deputado = Deputado::factory()->create();
    Voto::factory()->for($deputado)->for(Votacao::factory()->create(['data' => '2026-03-01', 'descricao' => 'Votação de março']))->create();
    Voto::factory()->for($deputado)->for(Votacao::factory()->create(['data' => '2026-10-01', 'descricao' => 'Votação de outubro']))->create();

    Livewire::test('pages::deputados.show', ['deputado' => $deputado])
        ->assertSeeInOrder(['Votação de outubro', 'Votação de março']);
});

it('summarizes the votes by option', function () {
    $deputado = Deputado::factory()->create();
    Voto::factory()->count(3)->for($deputado)->create(['voto' => 'Sim']);
    Voto::factory()->for($deputado)->create(['voto' => 'Não']);

    $resumo = Livewire::test('pages::deputados.show', ['deputado' => $deputado])->get('resumoDosVotos');

    expect($resumo->all())->toBe(['Sim' => 3, 'Não' => 1]);
});

it('does not show votes of other deputies', function () {
    $deputado = Deputado::factory()->create();
    Voto::factory()->for(Votacao::factory()->create(['descricao' => 'Votação de outra pessoa']))->create();

    Livewire::test('pages::deputados.show', ['deputado' => $deputado])
        ->assertDontSee('Votação de outra pessoa')
        ->assertSee('Nenhum voto nominal registrado.');
});

it('shows authored bills and leaves routine requests out', function () {
    $deputado = Deputado::factory()->create();
    ProposicaoAutor::factory()->for($deputado)->for(Proposicao::factory()->create(['sigla_tipo' => 'PL', 'numero' => 10, 'ano' => 2025]))->create();
    ProposicaoAutor::factory()->for($deputado)->for(Proposicao::factory()->create(['sigla_tipo' => 'REQ', 'numero' => 20, 'ano' => 2025]))->create();

    Livewire::test('pages::deputados.show', ['deputado' => $deputado])
        ->assertSee('PL 10/2025')
        ->assertDontSee('REQ 20/2025')
        ->assertSet('totalDeAutorias', 1);
});

it('shows the expenses of the most recent year by default', function () {
    $deputado = Deputado::factory()->create();
    Despesa::factory()->for($deputado)->create(['ano' => 2025, 'mes' => 3, 'valor_liquido' => 100, 'tipo_despesa' => 'TELEFONIA']);
    Despesa::factory()->for($deputado)->create(['ano' => 2026, 'mes' => 5, 'valor_liquido' => 1500.5, 'tipo_despesa' => 'PASSAGEM AÉREA - SIGEPA']);
    Despesa::factory()->for($deputado)->create(['ano' => 2026, 'mes' => 5, 'valor_liquido' => 499.5, 'tipo_despesa' => 'PASSAGEM AÉREA - SIGEPA']);

    $pagina = Livewire::test('pages::deputados.show', ['deputado' => $deputado]);

    expect($pagina->get('anoDasDespesas'))->toBe(2026)
        ->and($pagina->get('despesasPorCategoria')->sole()->total)->toBe(2000.0)
        ->and($pagina->get('despesasPorMes')[5])->toBe(2000.0)
        ->and($pagina->get('despesasPorMes')[3])->toBe(0.0);
    $pagina->assertSee('Passagem aérea - sigepa');
});

it('switches the expenses to the chosen year', function () {
    $deputado = Deputado::factory()->create();
    Despesa::factory()->for($deputado)->create(['ano' => 2025, 'valor_liquido' => 100, 'tipo_despesa' => 'TELEFONIA']);
    Despesa::factory()->for($deputado)->create(['ano' => 2026, 'valor_liquido' => 900, 'tipo_despesa' => 'COMBUSTÍVEIS E LUBRIFICANTES.']);

    Livewire::test('pages::deputados.show', ['deputado' => $deputado])
        ->set('ano', 2025)
        ->assertSee('Telefonia')
        ->assertDontSee('Combustíveis e lubrificantes');
});

it('falls back to the most recent year when the requested year has no expenses', function () {
    $deputado = Deputado::factory()->create();
    Despesa::factory()->for($deputado)->create(['ano' => 2026]);

    $this->get(route('deputados.show', ['deputado' => $deputado, 'ano' => 1999]))->assertOk();

    expect(Livewire::withQueryParams(['ano' => 1999])->test('pages::deputados.show', ['deputado' => $deputado])->get('anoDasDespesas'))
        ->toBe(2026);
});

it('does not include expenses of other deputies', function () {
    $deputado = Deputado::factory()->create();
    Despesa::factory()->create(['ano' => 2026]);

    Livewire::test('pages::deputados.show', ['deputado' => $deputado])
        ->assertSee('Nenhuma despesa registrada.');
});
