<?php

namespace App\Services\Camara\Importadores;

use App\Models\Votacao;
use App\Services\Camara\ImportadorDeArquivo;
use Illuminate\Support\LazyCollection;

class ImportadorDeVotacoes implements ImportadorDeArquivo
{
    use ConverteValores;

    public function importar(LazyCollection $linhas, int $ano): int
    {
        $total = 0;

        $linhas->chunk(1000)->each(function (LazyCollection $lote) use (&$total): void {
            $registros = $lote->map(fn (array $linha): array => [
                'id' => $linha['id'],
                'data' => $linha['data'],
                'data_hora_registro' => $linha['dataHoraRegistro'],
                'id_orgao' => $this->id($linha['idOrgao']),
                'sigla_orgao' => $linha['siglaOrgao'],
                'id_evento' => $this->id($linha['idEvento']),
                'aprovacao' => $this->booleano($linha['aprovacao']),
                'votos_sim' => (int) $linha['votosSim'],
                'votos_nao' => (int) $linha['votosNao'],
                'votos_outros' => (int) $linha['votosOutros'],
                'descricao' => $linha['descricao'],
            ])->keyBy('id')->values()->all();

            Votacao::upsert($registros, uniqueBy: ['id'], update: [
                'data', 'data_hora_registro', 'id_orgao', 'sigla_orgao', 'id_evento',
                'aprovacao', 'votos_sim', 'votos_nao', 'votos_outros', 'descricao',
            ]);

            $total += count($registros);
        });

        return $total;
    }
}
