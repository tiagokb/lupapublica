<?php

namespace Database\Factories;

use App\Models\Votacao;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Votacao>
 */
class VotacaoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => fake()->unique()->numberBetween(1000000, 9999999).'-'.fake()->numberBetween(1, 200),
            'data' => fake()->dateTimeBetween('-1 year')->format('Y-m-d'),
            'data_hora_registro' => null,
            'id_orgao' => 180,
            'sigla_orgao' => 'PLEN',
            'id_evento' => null,
            'aprovacao' => true,
            'votos_sim' => 0,
            'votos_nao' => 0,
            'votos_outros' => 0,
            'descricao' => fake()->sentence(),
        ];
    }
}
