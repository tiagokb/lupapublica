<?php

namespace App\Services\Camara\Importadores;

use App\Models\Despesa;
use App\Services\Camara\ImportadorDeArquivo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * Importa a cota parlamentar de um ano.
 *
 * O arquivo não tem uma chave única confiável por linha, então o ano inteiro é
 * substituído dentro de uma transação: quem consulta nunca vê o ano pela metade.
 */
class ImportadorDeDespesas implements ImportadorDeArquivo
{
    use ConverteValores;

    public function importar(LazyCollection $linhas, int $ano): int
    {
        return DB::transaction(function () use ($linhas, $ano): int {
            Despesa::query()->where('ano', $ano)->delete();

            $total = 0;
            $agora = now();

            $linhas->chunk(1000)->each(function (LazyCollection $lote) use (&$total, $agora, $ano): void {
                $registros = $lote->map(fn (array $linha): array => [
                    'deputado_id' => $this->id($linha['ideCadastro']),
                    'ano' => $ano,
                    'mes' => (int) $linha['numMes'],
                    'tipo_despesa' => (string) $linha['txtDescricao'],
                    'fornecedor' => $linha['txtFornecedor'],
                    'cnpj_cpf_fornecedor' => $linha['txtCNPJCPF'],
                    'data_emissao' => $linha['datEmissao'],
                    'valor_documento' => $this->decimal($linha['vlrDocumento']),
                    'valor_glosa' => $this->decimal($linha['vlrGlosa']),
                    'valor_liquido' => $this->decimal($linha['vlrLiquido']),
                    'id_documento' => $this->id($linha['ideDocumento']),
                    'url_documento' => $linha['urlDocumento'],
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ])->values()->all();

                Despesa::query()->insert($registros);

                $total += count($registros);
            });

            return $total;
        });
    }
}
