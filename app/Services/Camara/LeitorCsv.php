<?php

namespace App\Services\Camara;

use Illuminate\Support\LazyCollection;
use RuntimeException;
use ZipArchive;

/**
 * Lê os CSVs da Câmara (separados por ";", UTF-8 com BOM) linha a linha,
 * inclusive de dentro de um .zip, sem carregar o arquivo inteiro na memória.
 */
class LeitorCsv
{
    /**
     * @return LazyCollection<int, array<string, string|null>>
     */
    public function linhas(string $caminho): LazyCollection
    {
        $origem = str_ends_with($caminho, '.zip') ? $this->primeiraEntradaDoZip($caminho) : $caminho;

        return LazyCollection::make(function () use ($origem) {
            $arquivo = fopen($origem, 'r');

            if ($arquivo === false) {
                throw new RuntimeException("Não foi possível abrir {$origem}.");
            }

            try {
                $cabecalho = fgetcsv($arquivo, separator: ';', escape: '');

                if ($cabecalho === false) {
                    return;
                }

                // O BOM vem antes da primeira aspa, então o fgetcsv mantém as aspas desse campo.
                $cabecalho[0] = trim(str_replace("\u{FEFF}", '', (string) $cabecalho[0]), '"');
                $colunas = count($cabecalho);

                while (($valores = fgetcsv($arquivo, separator: ';', escape: '')) !== false) {
                    if ($valores === [null]) {
                        continue;
                    }

                    $valores = array_pad(array_slice($valores, 0, $colunas), $colunas, null);

                    yield array_combine(
                        $cabecalho,
                        array_map(fn (?string $valor): ?string => $valor === null || trim($valor) === '' ? null : $valor, $valores),
                    );
                }
            } finally {
                fclose($arquivo);
            }
        });
    }

    private function primeiraEntradaDoZip(string $caminho): string
    {
        $zip = new ZipArchive;

        if ($zip->open($caminho) !== true) {
            throw new RuntimeException("Arquivo zip inválido: {$caminho}.");
        }

        $entrada = $zip->getNameIndex(0);
        $zip->close();

        if ($entrada === false) {
            throw new RuntimeException("Arquivo zip vazio: {$caminho}.");
        }

        return "zip://{$caminho}#{$entrada}";
    }
}
