<?php

use App\Models\Deputado;
use App\Models\Proposicao;
use Livewire\Livewire;

it('renders the search page', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Quem representa você na Câmara?');
});

it('finds deputies ignoring accents and letter case', function () {
    Deputado::factory()->create(['nome' => 'José Conceição']);
    Deputado::factory()->create(['nome' => 'Maria Silva']);

    Livewire::test('pages::home')
        ->set('busca', 'JOSE CONCEICAO')
        ->assertSee('José Conceição')
        ->assertDontSee('Maria Silva');
});

it('lists deputies in office before those who left', function () {
    Deputado::factory()->create(['nome' => 'Ana Antiga', 'em_exercicio' => false]);
    Deputado::factory()->create(['nome' => 'Ana Atual', 'em_exercicio' => true]);

    Livewire::test('pages::home')
        ->set('busca', 'ana')
        ->assertSeeInOrder(['Ana Atual', 'Ana Antiga']);
});

it('does not search with fewer than two letters', function () {
    Deputado::factory()->create(['nome' => 'Abel Alves']);

    Livewire::test('pages::home')
        ->set('busca', 'a')
        ->assertDontSee('Abel Alves');
});

it('tells the visitor when no deputy matches', function () {
    Livewire::test('pages::home')
        ->set('busca', 'ninguém')
        ->assertSee('Nenhum deputado encontrado com “ninguém”.');
});

it('restores the search from the query string', function () {
    Deputado::factory()->create(['nome' => 'Tabata Amaral']);

    $this->get(route('home', ['q' => 'tabata']))
        ->assertOk()
        ->assertSee('Tabata Amaral');
});

it('shows the most recently moved bills and leaves routine requests out', function () {
    Proposicao::factory()->create(['sigla_tipo' => 'PL', 'numero' => 1, 'ano' => 2026, 'status_data_hora' => '2026-11-01 10:00:00']);
    Proposicao::factory()->create(['sigla_tipo' => 'PEC', 'numero' => 2, 'ano' => 2026, 'status_data_hora' => '2026-11-10 10:00:00']);
    Proposicao::factory()->create(['sigla_tipo' => 'REQ', 'numero' => 3, 'ano' => 2026, 'status_data_hora' => '2026-11-12 10:00:00']);

    Livewire::test('pages::home')
        ->assertSeeInOrder(['PEC 2/2026', 'PL 1/2026'])
        ->assertDontSee('REQ 3/2026');
});

it('links each bill in the feed to its page', function () {
    $proposicao = Proposicao::factory()->create(['status_data_hora' => '2026-11-01 10:00:00']);

    Livewire::test('pages::home')
        ->assertSeeHtml(route('proposicoes.show', $proposicao));
});
