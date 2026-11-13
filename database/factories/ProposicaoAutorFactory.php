<?php

namespace Database\Factories;

use App\Models\Deputado;
use App\Models\Proposicao;
use App\Models\ProposicaoAutor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProposicaoAutor>
 */
class ProposicaoAutorFactory extends Factory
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
            'ordem_assinatura' => fake()->unique()->numberBetween(1, 100000),
            'deputado_id' => Deputado::factory(),
            'nome' => fake()->name(),
            'tipo' => 'Deputado(a)',
            'sigla_partido' => 'PT',
            'sigla_uf' => 'SP',
            'proponente' => true,
        ];
    }
}
