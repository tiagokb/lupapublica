<?php

namespace App\Services\Camara\Importadores;

use App\Models\Voto;
use App\Services\Camara\ImportadorDeArquivo;
use Illuminate\Support\LazyCollection;

class ImportadorDeVotos implements ImportadorDeArquivo
{
    use ConverteValores;

    public function importar(LazyCollection $linhas, int $ano): int
    {
        $total = 0;

        $linhas
            ->filter(fn (array $linha): bool => $this->id($linha['deputado_id']) !== null)
            ->chunk(1000)
            ->each(function (LazyCollection $lote) use (&$total): void {
                $registros = $lote->map(fn (array $linha): array => [
                    'votacao_id' => $linha['idVotacao'],
                    'deputado_id' => $this->id($linha['deputado_id']),
                    'voto' => $linha['voto'],
                    'data_hora_voto' => $linha['dataHoraVoto'],
                    'sigla_partido' => $linha['deputado_siglaPartido'],
                    'sigla_uf' => $linha['deputado_siglaUf'],
                ])->keyBy(fn (array $voto): string => $voto['votacao_id'].'|'.$voto['deputado_id'])->values()->all();

                Voto::upsert($registros, uniqueBy: ['votacao_id', 'deputado_id'], update: [
                    'voto', 'data_hora_voto', 'sigla_partido', 'sigla_uf',
                ]);

                $total += count($registros);
            });

        return $total;
    }
}
