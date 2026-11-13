<?php

namespace App\Services\Camara\Importadores;

use App\Models\Proposicao;
use App\Services\Camara\ImportadorDeArquivo;
use Illuminate\Support\LazyCollection;

class ImportadorDeProposicoes implements ImportadorDeArquivo
{
    use ConverteValores;

    public function importar(LazyCollection $linhas, int $ano): int
    {
        $total = 0;
        $agora = now();

        $linhas->chunk(500)->each(function (LazyCollection $lote) use (&$total, $agora): void {
            $registros = $lote->map(fn (array $linha): array => [
                'id' => (int) $linha['id'],
                'sigla_tipo' => $linha['siglaTipo'],
                'numero' => (int) $linha['numero'],
                'ano' => (int) $linha['ano'],
                'descricao_tipo' => $linha['descricaoTipo'],
                'ementa' => $linha['ementa'],
                'ementa_detalhada' => $linha['ementaDetalhada'],
                'keywords' => $linha['keywords'],
                'data_apresentacao' => $linha['dataApresentacao'],
                'url_inteiro_teor' => $linha['urlInteiroTeor'],
                'status_data_hora' => $linha['ultimoStatus_dataHora'],
                'status_sequencia' => $this->id($linha['ultimoStatus_sequencia']),
                'status_sigla_orgao' => $linha['ultimoStatus_siglaOrgao'],
                'status_regime' => $linha['ultimoStatus_regime'],
                'status_descricao_tramitacao' => $linha['ultimoStatus_descricaoTramitacao'],
                'status_descricao_situacao' => $linha['ultimoStatus_descricaoSituacao'],
                'status_despacho' => $linha['ultimoStatus_despacho'],
                'status_apreciacao' => $linha['ultimoStatus_apreciacao'],
                'sincronizada_em' => $agora,
            ])->keyBy('id')->values()->all();

            Proposicao::upsert($registros, uniqueBy: ['id'], update: array_keys(array_diff_key($registros[0], ['id' => true])));

            $total += count($registros);
        });

        return $total;
    }
}
