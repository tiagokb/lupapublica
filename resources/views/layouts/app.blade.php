<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ?? config('app.name') }}</title>
        <meta name="description" content="Veja como votam, o que propõem e quanto gastam os deputados federais, com dados abertos da Câmara dos Deputados.">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-stone-50 text-stone-900 antialiased dark:bg-stone-950 dark:text-stone-100">
        <div class="flex min-h-screen flex-col">
            <header class="border-b border-stone-200 bg-white dark:border-stone-800 dark:bg-stone-900">
                <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-4">
                    <a href="{{ route('home') }}" wire:navigate class="flex items-center gap-2 font-semibold tracking-tight">
                        <svg class="size-6 text-emerald-700 dark:text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.5" />
                            <path d="m15.5 15.5 5 5" stroke-linecap="round" />
                        </svg>
                        <span>{{ config('app.name') }}</span>
                    </a>
                    <p class="hidden text-sm text-stone-500 sm:block dark:text-stone-400">O que acontece na Câmara, sem complicação.</p>
                </div>
            </header>

            <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-8">
                {{ $slot }}
            </main>

            <footer class="border-t border-stone-200 py-6 text-sm text-stone-500 dark:border-stone-800 dark:text-stone-400">
                <div class="mx-auto flex max-w-5xl flex-col gap-1 px-4 sm:flex-row sm:justify-between">
                    <p>
                        Fonte: <a href="https://dadosabertos.camara.leg.br" class="underline underline-offset-2 hover:text-stone-700 dark:hover:text-stone-200" rel="noopener" target="_blank">Dados Abertos da Câmara dos Deputados</a>.
                    </p>
                    @if ($ultimaAtualizacao)
                        <p>Dados atualizados em {{ $ultimaAtualizacao->format('d/m/Y \à\s H\hi') }}.</p>
                    @endif
                </div>
            </footer>
        </div>

        @livewireScripts
    </body>
</html>
