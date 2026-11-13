<?php

namespace App\Jobs;

use App\Models\Partido;
use App\Services\Camara\CamaraApi;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Atualiza a lista de partidos com deputados em exercício.
 */
class SincronizarPartidos implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public int $timeout = 120;

    public function handle(CamaraApi $api): void
    {
        $registros = collect($api->partidos())
            ->map(fn (array $partido): array => [
                'id' => (int) $partido['id'],
                'sigla' => $partido['sigla'],
                'nome' => $partido['nome'],
            ])
            ->keyBy('id')
            ->values()
            ->all();

        if ($registros !== []) {
            Partido::upsert($registros, uniqueBy: ['id'], update: ['sigla', 'nome']);
        }
    }
}
