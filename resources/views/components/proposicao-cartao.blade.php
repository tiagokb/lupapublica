@props(['proposicao'])

<article {{ $attributes->class('rounded-xl border border-stone-200 bg-white p-4 dark:border-stone-800 dark:bg-stone-900') }}>
    <div class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
        <h3 class="font-semibold">
            <a href="{{ route('proposicoes.show', $proposicao) }}" wire:navigate class="hover:underline">{{ $proposicao->identificacao() }}</a>
        </h3>
        @if ($proposicao->status_data_hora)
            <time datetime="{{ $proposicao->status_data_hora->toIso8601String() }}" class="text-xs text-stone-500 dark:text-stone-400">
                {{ $proposicao->status_data_hora->format('d/m/Y') }}
            </time>
        @endif
    </div>

    @if ($proposicao->ementa)
        <p class="mt-2 text-sm leading-relaxed text-stone-700 dark:text-stone-300">{{ Str::limit($proposicao->ementa, 260) }}</p>
    @endif

    @if ($proposicao->status_descricao_situacao)
        <p class="mt-3 text-xs text-stone-500 dark:text-stone-400">
            <span class="font-medium text-stone-700 dark:text-stone-300">Situação:</span>
            {{ $proposicao->status_descricao_situacao }}
            @if ($proposicao->status_sigla_orgao)
                · {{ $proposicao->status_sigla_orgao }}
            @endif
        </p>
    @endif

    <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm">
        <a href="{{ route('proposicoes.show', $proposicao) }}" wire:navigate class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">Ver detalhes e votações</a>
        @if ($proposicao->url_inteiro_teor)
            <a href="{{ $proposicao->url_inteiro_teor }}" target="_blank" rel="noopener" class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">Texto completo</a>
        @endif
    </div>
</article>
