@props(['voto'])

@php
    $estilo = match ($voto) {
        'Sim' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
        'Não' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300',
        'Abstenção', 'Obstrução' => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
        default => 'bg-stone-100 text-stone-700 dark:bg-stone-800 dark:text-stone-300',
    };

    $rotulo = match ($voto) {
        null => 'Sem registro',
        'Artigo 17' => 'Presidindo (art. 17)',
        default => $voto,
    };
@endphp

<span {{ $attributes->class(['inline-flex shrink-0 items-center rounded-full px-2.5 py-0.5 text-xs font-semibold', $estilo]) }}>
    {{ $rotulo }}
</span>
