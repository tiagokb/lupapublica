<?php

use Illuminate\Support\Facades\Route;

Route::livewire('/', 'pages::home')->name('home');

Route::livewire('/deputados/{deputado}', 'pages::deputados.show')->name('deputados.show');

Route::livewire('/proposicoes/{proposicao}', 'pages::proposicoes.show')->name('proposicoes.show');
