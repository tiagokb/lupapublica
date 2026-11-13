<?php

namespace Database\Factories;

use App\Models\Proposicao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Proposicao>
 */
class ProposicaoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => fake()->unique()->numberBetween(1000000, 9999999),
            'sigla_tipo' => 'PL',
            'numero' => fake()->numberBetween(1, 6000),
            'ano' => (int) now()->format('Y'),
            'descricao_tipo' => 'Projeto de Lei',
            'ementa' => fake()->sentence(12),
            'data_apresentacao' => fake()->dateTimeBetween('-1 year'),
            'status_descricao_situacao' => 'Aguardando Parecer',
            'sincronizada_em' => now(),
        ];
    }
}
