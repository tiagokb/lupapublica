<?php

use App\Jobs\ComplementarProposicoes;
use App\Jobs\SincronizarTramitacoes;
use Illuminate\Support\Facades\Schedule;

/*
| A Câmara regenera os arquivos anuais de madrugada (entre 3h e 5h, horário de
| Brasília). A verificação é barata, só um HEAD por arquivo, e só o que mudou
| é baixado. Por isso rodamos duas vezes ao dia: a segunda execução cobre
| falhas da primeira.
*/
Schedule::command('camara:sincronizar')
    ->twiceDailyAt(8, 20)
    ->withoutOverlapping()
    ->onOneServer();

Schedule::job(new ComplementarProposicoes)
    ->hourly()
    ->withoutOverlapping()
    ->onOneServer();

Schedule::job(new SincronizarTramitacoes)
    ->hourlyAt(30)
    ->withoutOverlapping()
    ->onOneServer();
