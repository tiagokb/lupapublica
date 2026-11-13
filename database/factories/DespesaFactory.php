<?php

namespace Database\Factories;

use App\Models\Deputado;
use App\Models\Despesa;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Despesa>
 */
class DespesaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'deputado_id' => Deputado::factory(),
            'ano' => (int) now()->format('Y'),
            'mes' => fake()->numberBetween(1, 12),
            'tipo_despesa' => fake()->randomElement(['COMBUSTÍVEIS E LUBRIFICANTES.', 'PASSAGEM AÉREA - SIGEPA', 'TELEFONIA']),
            'fornecedor' => fake()->company(),
            'cnpj_cpf_fornecedor' => null,
            'data_emissao' => fake()->dateTimeBetween('-1 year'),
            'valor_documento' => fake()->randomFloat(2, 10, 5000),
            'valor_glosa' => 0,
            'valor_liquido' => fake()->randomFloat(2, 10, 5000),
            'id_documento' => null,
            'url_documento' => null,
        ];
    }
}
