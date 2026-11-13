<?php

namespace Database\Factories;

use App\Enums\ArquivoCamara;
use App\Models\ArquivoSincronizado;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ArquivoSincronizado>
 */
class ArquivoSincronizadoFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'arquivo' => ArquivoCamara::Votacoes,
            'ano' => (int) now()->format('Y'),
            'url' => fake()->url(),
            'etag' => null,
            'last_modified' => null,
            'tamanho' => null,
            'linhas_importadas' => null,
            'verificado_em' => null,
            'importado_em' => null,
        ];
    }
}
