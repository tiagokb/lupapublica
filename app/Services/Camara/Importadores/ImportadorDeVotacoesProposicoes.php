<?php

namespace App\Services\Camara\Importadores;

use App\Models\Proposicao;
use App\Services\Camara\ImportadorDeArquivo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * Liga votações às proposições votadas.
 *
 * Proposições que ainda não existem no banco (em geral, apresentadas antes do
 * período importado) são criadas como registro parcial, com `sincronizada_em`
 * nulo, para serem completadas depois pela API.
 */
class ImportadorDeVotacoesProposicoes implements ImportadorDeArquivo
{
    use ConverteValores;

    public function importar(LazyCollection $linhas, int $ano): int
    {
        $total = 0;

        $linhas
            ->filter(fn (array $linha): bool => $this->id($linha['proposicao_id']) !== null)
            ->chunk(1000)
            ->each(function (LazyCollection $lote) use (&$total): void {
                $agora = now();

                $parciais = $lote
                    ->unique('proposicao_id')
                    ->map(fn (array $linha): array => [
                        'id' => (int) $linha['proposicao_id'],
                        'sigla_tipo' => (string) $linha['proposicao_siglaTipo'],
                        'numero' => (int) $linha['proposicao_numero'],
                        'ano' => (int) $linha['proposicao_ano'],
                        'ementa' => $linha['proposicao_ementa'],
                        'created_at' => $agora,
                        'updated_at' => $agora,
                    ])->values()->all();

                $vinculos = $lote->map(fn (array $linha): array => [
                    'votacao_id' => $linha['idVotacao'],
                    'proposicao_id' => (int) $linha['proposicao_id'],
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ])->values()->all();

                Proposicao::query()->insertOrIgnore($parciais);
                DB::table('votacao_proposicao')->insertOrIgnore($vinculos);

                $total += count($vinculos);
            });

        return $total;
    }
}
