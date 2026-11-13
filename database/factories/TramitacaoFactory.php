<?php

namespace Database\Factories;

use App\Models\Proposicao;
use App\Models\Tramitacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tramitacao>
 */
class TramitacaoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'proposicao_id' => Proposicao::factory(),
            'sequencia' => fake()->unique()->numberBetween(1, 100000),
            'data_hora' => fake()->dateTimeBetween('-1 year'),
            'sigla_orgao' => fake()->randomElement(['PLEN', 'CCJC', 'MESA', 'CFT']),
            'descricao_tramitacao' => fake()->randomElement(['Apresentação de Proposição', 'Designação de Relator(a)', 'Parecer do(a) Relator(a)']),
            'descricao_situacao' => 'Aguardando Parecer',
            'despacho' => fake()->sentence(),
            'regime' => 'Ordinário (Art. 151, III, RICD)',
            'url' => null,
        ];
    }
}
