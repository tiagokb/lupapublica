<?php

namespace App\Services\Camara\Importadores;

use App\Models\ProposicaoAutor;
use App\Services\Camara\ImportadorDeArquivo;
use Illuminate\Support\LazyCollection;

class ImportadorDeAutores implements ImportadorDeArquivo
{
    use ConverteValores;

    public function importar(LazyCollection $linhas, int $ano): int
    {
        $total = 0;

        $linhas->chunk(1000)->each(function (LazyCollection $lote) use (&$total): void {
            $registros = $lote->map(fn (array $linha): array => [
                'proposicao_id' => (int) $linha['idProposicao'],
                'ordem_assinatura' => (int) $linha['ordemAssinatura'],
                'deputado_id' => $this->id($linha['idDeputadoAutor']),
                'nome' => (string) $linha['nomeAutor'],
                'tipo' => $linha['tipoAutor'],
                'sigla_partido' => $linha['siglaPartidoAutor'],
                'sigla_uf' => $linha['siglaUFAutor'],
                'proponente' => (bool) $this->booleano($linha['proponente']),
            ])->keyBy(fn (array $autor): string => $autor['proposicao_id'].'|'.$autor['ordem_assinatura'])->values()->all();

            ProposicaoAutor::upsert($registros, uniqueBy: ['proposicao_id', 'ordem_assinatura'], update: [
                'deputado_id', 'nome', 'tipo', 'sigla_partido', 'sigla_uf', 'proponente',
            ]);

            $total += count($registros);
        });

        return $total;
    }
}
