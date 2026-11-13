<?php

namespace App\Console\Commands;

use App\Enums\ArquivoCamara;
use App\Jobs\ComplementarProposicoes;
use App\Jobs\SincronizarArquivoAnual;
use App\Jobs\SincronizarDeputados;
use App\Jobs\SincronizarPartidos;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

#[Signature('camara:sincronizar
    {--ano=* : Anos a verificar (padrão: do ano inicial configurado até o atual)}
    {--arquivo=* : Arquivos a verificar (padrão: todos)}
    {--forcar : Reimporta mesmo que o arquivo não tenha mudado}
    {--agora : Executa no próprio processo em vez de enfileirar}')]
#[Description('Verifica os dados abertos da Câmara e importa o que mudou')]
class SincronizarCamara extends Command
{
    public function handle(): int
    {
        $arquivos = $this->arquivos();
        $anos = $this->anos();

        if ($arquivos === null || $anos === null) {
            return self::FAILURE;
        }

        $jobs = [new SincronizarPartidos, new SincronizarDeputados];

        foreach ($anos as $ano) {
            foreach ($arquivos as $arquivo) {
                $jobs[] = new SincronizarArquivoAnual($arquivo, $ano, (bool) $this->option('forcar'));
            }
        }

        if ($this->option('agora')) {
            $jobs[] = new ComplementarProposicoes;
        }

        if (! $this->option('agora')) {
            foreach ($jobs as $job) {
                dispatch($job);
            }

            $this->info(sprintf('%d tarefas enfileiradas (%s).', count($jobs), implode(', ', $anos)));

            return self::SUCCESS;
        }

        return $this->executarAgora($jobs);
    }

    /**
     * Executa cada tarefa no processo atual. A falha de uma não impede as outras,
     * como acontece na fila, mas o comando termina com erro.
     *
     * @param  list<object>  $jobs
     */
    private function executarAgora(array $jobs): int
    {
        $falhas = 0;

        foreach ($jobs as $job) {
            $descricao = $job instanceof SincronizarArquivoAnual
                ? "{$job->arquivo->value} {$job->ano}"
                : class_basename($job);

            try {
                dispatch_sync($job);
                $this->line("  ok     {$descricao}");
            } catch (Throwable $exception) {
                report($exception);
                $falhas++;
                $this->error("  falhou {$descricao}: ".Str::limit($exception->getMessage(), 200));
            }
        }

        $this->info(sprintf('%d tarefas executadas, %d com falha.', count($jobs), $falhas));

        return $falhas === 0 ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return list<ArquivoCamara>|null
     */
    private function arquivos(): ?array
    {
        $nomes = $this->option('arquivo');

        if ($nomes === []) {
            return ArquivoCamara::cases();
        }

        $arquivos = [];

        foreach ($nomes as $nome) {
            $arquivo = ArquivoCamara::tryFrom($nome);

            if ($arquivo === null) {
                $validos = implode(', ', array_column(ArquivoCamara::cases(), 'value'));
                $this->error("Arquivo desconhecido: {$nome}. Use um destes: {$validos}.");

                return null;
            }

            $arquivos[] = $arquivo;
        }

        return $arquivos;
    }

    /**
     * @return list<int>|null
     */
    private function anos(): ?array
    {
        $anoInicial = (int) config('camara.ano_inicial');
        $anoAtual = now()->year;
        $anos = $this->option('ano');

        if ($anos === []) {
            return range($anoInicial, $anoAtual);
        }

        foreach ($anos as $ano) {
            if (! ctype_digit((string) $ano) || (int) $ano < 2000 || (int) $ano > $anoAtual) {
                $this->error("Ano inválido: {$ano}. Use um ano entre 2000 e {$anoAtual}.");

                return null;
            }
        }

        return array_values(array_unique(array_map('intval', $anos)));
    }
}
