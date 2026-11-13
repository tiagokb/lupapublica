<?php

namespace App\Enums;

use App\Services\Camara\ImportadorDeArquivo;
use App\Services\Camara\Importadores\ImportadorDeAutores;
use App\Services\Camara\Importadores\ImportadorDeDespesas;
use App\Services\Camara\Importadores\ImportadorDeProposicoes;
use App\Services\Camara\Importadores\ImportadorDeVotacoes;
use App\Services\Camara\Importadores\ImportadorDeVotacoesProposicoes;
use App\Services\Camara\Importadores\ImportadorDeVotos;

/**
 * Arquivos anuais publicados pela Câmara. O valor é o nome usado na URL do arquivo.
 */
enum ArquivoCamara: string
{
    case Proposicoes = 'proposicoes';
    case Autores = 'proposicoesAutores';
    case Votacoes = 'votacoes';
    case VotacoesProposicoes = 'votacoesProposicoes';
    case Votos = 'votacoesVotos';
    case Despesas = 'cotas';

    public function url(int $ano): string
    {
        if ($this === self::Despesas) {
            return rtrim(config('camara.cotas_url'), '/')."/Ano-{$ano}.csv.zip";
        }

        return rtrim(config('camara.arquivos_url'), '/')."/{$this->value}/csv/{$this->value}-{$ano}.csv";
    }

    /**
     * @return class-string<ImportadorDeArquivo>
     */
    public function importador(): string
    {
        return match ($this) {
            self::Proposicoes => ImportadorDeProposicoes::class,
            self::Autores => ImportadorDeAutores::class,
            self::Votacoes => ImportadorDeVotacoes::class,
            self::VotacoesProposicoes => ImportadorDeVotacoesProposicoes::class,
            self::Votos => ImportadorDeVotos::class,
            self::Despesas => ImportadorDeDespesas::class,
        };
    }
}
