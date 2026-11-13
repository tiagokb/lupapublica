<?php

namespace Database\Factories;

use App\Models\Deputado;
use App\Models\Votacao;
use App\Models\Voto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Voto>
 */
class VotoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'votacao_id' => Votacao::factory(),
            'deputado_id' => Deputado::factory(),
            'voto' => fake()->randomElement(['Sim', 'Não', 'Abstenção', 'Obstrução']),
            'data_hora_voto' => null,
            'sigla_partido' => 'PT',
            'sigla_uf' => 'SP',
        ];
    }
}
