<?php

namespace Database\Factories;

use App\Models\Deputado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Deputado>
 */
class DeputadoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => fake()->unique()->numberBetween(100000, 999999),
            'nome' => fake()->name(),
            'nome_busca' => fn (array $atributos): string => Deputado::normalizarParaBusca($atributos['nome']),
            'sigla_partido' => fake()->randomElement(['PT', 'PL', 'MDB', 'PSD', 'UNIÃO', 'PP']),
            'sigla_uf' => fake()->randomElement(['SP', 'RJ', 'MG', 'BA', 'RS', 'PR']),
            'id_legislatura' => 57,
            'url_foto' => null,
            'email' => fake()->safeEmail(),
            'em_exercicio' => true,
        ];
    }
}
