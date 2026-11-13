<?php

namespace App\Jobs;

use App\Models\Deputado;
use App\Services\Camara\CamaraApi;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Atualiza os deputados da legislatura atual e marca quem está em exercício.
 */
class SincronizarDeputados implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300];

    public int $timeout = 300;

    public function handle(CamaraApi $api): void
    {
        $emExercicio = $api->deputadosEmExercicio();

        if ($emExercicio === []) {
            return;
        }

        $idLegislatura = (int) $emExercicio[0]['idLegislatura'];
        $idsEmExercicio = array_flip(array_map(fn (array $deputado): int => (int) $deputado['id'], $emExercicio));

        // A lista da legislatura tem uma linha por passagem (troca de partido, suplência),
        // então quem está em exercício usa o registro da lista atual, que traz o partido de hoje.
        $registros = collect($api->deputadosDaLegislatura($idLegislatura))
            ->keyBy('id')
            ->replace(collect($emExercicio)->keyBy('id'))
            ->map(fn (array $deputado): array => [
                'id' => (int) $deputado['id'],
                'nome' => $deputado['nome'],
                'nome_busca' => Deputado::normalizarParaBusca($deputado['nome']),
                'sigla_partido' => $deputado['siglaPartido'] ?: null,
                'sigla_uf' => $deputado['siglaUf'] ?: null,
                'id_legislatura' => (int) $deputado['idLegislatura'],
                'url_foto' => $deputado['urlFoto'] ?: null,
                'email' => $deputado['email'] ?: null,
                'em_exercicio' => isset($idsEmExercicio[(int) $deputado['id']]),
            ]);

        DB::transaction(function () use ($registros): void {
            $registros->chunk(500)->each(function ($lote): void {
                Deputado::upsert($lote->values()->all(), uniqueBy: ['id'], update: [
                    'nome', 'nome_busca', 'sigla_partido', 'sigla_uf', 'id_legislatura', 'url_foto', 'email', 'em_exercicio',
                ]);
            });

            Deputado::query()
                ->where('em_exercicio', true)
                ->whereNotIn('id', $registros->keys())
                ->update(['em_exercicio' => false]);
        });
    }
}
