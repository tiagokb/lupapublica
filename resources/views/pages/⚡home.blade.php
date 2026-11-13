<?php

use App\Models\Deputado;
use App\Models\Proposicao;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Lupa Pública: acompanhe os deputados federais')] class extends Component
{
    /**
     * Termos com menos letras que isso retornariam boa parte da Câmara.
     */
    public const int MINIMO_DE_LETRAS = 2;

    #[Url(as: 'q', except: '')]
    public string $busca = '';

    /**
     * @return Collection<int, Deputado>
     */
    #[Computed]
    public function deputados(): Collection
    {
        if (mb_strlen(trim($this->busca)) < self::MINIMO_DE_LETRAS) {
            return new Collection;
        }

        return Deputado::query()
            ->buscarPorNome($this->busca)
            ->orderByDesc('em_exercicio')
            ->orderBy('nome')
            ->limit(24)
            ->get();
    }

    /**
     * Proposições de lei com movimentação mais recente.
     *
     * @return Collection<int, Proposicao>
     */
    #[Computed]
    public function ultimasProposicoes(): Collection
    {
        return Proposicao::query()
            ->principais()
            ->whereNotNull('status_data_hora')
            ->orderByDesc('status_data_hora')
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }
};
?>

<div class="flex flex-col gap-12">
    <section class="flex flex-col gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">Quem representa você na Câmara?</h1>
            <p class="mt-2 max-w-2xl text-stone-600 dark:text-stone-400">
                Pesquise um deputado federal para ver como ele votou, o que propôs e quanto gastou da cota parlamentar.
            </p>
        </div>

        <div class="relative max-w-xl">
            <label for="busca" class="sr-only">Nome do deputado</label>
            <svg class="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-stone-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <circle cx="10.5" cy="10.5" r="6.5" />
                <path d="m15.5 15.5 5 5" stroke-linecap="round" />
            </svg>
            <input
                id="busca"
                type="search"
                wire:model.live.debounce.300ms="busca"
                placeholder="Digite o nome, por exemplo: Tabata"
                autocomplete="off"
                autofocus
                class="w-full rounded-xl border border-stone-300 bg-white py-3 pr-4 pl-10 text-base shadow-sm outline-none placeholder:text-stone-400 focus:border-emerald-600 focus:ring-2 focus:ring-emerald-600/20 dark:border-stone-700 dark:bg-stone-900"
            >
        </div>

        <div wire:loading.delay.class="opacity-50" wire:target="busca">
            @if (mb_strlen(trim($busca)) >= self::MINIMO_DE_LETRAS)
                @if ($this->deputados->isEmpty())
                    <p class="text-stone-600 dark:text-stone-400">Nenhum deputado encontrado com “{{ $busca }}”.</p>
                @else
                    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($this->deputados as $deputado)
                            <li wire:key="deputado-{{ $deputado->id }}">
                                <a
                                    href="{{ route('deputados.show', $deputado) }}"
                                    wire:navigate
                                    class="flex items-center gap-3 rounded-xl border border-stone-200 bg-white p-3 transition hover:border-emerald-600 dark:border-stone-800 dark:bg-stone-900 dark:hover:border-emerald-500"
                                >
                                    @if ($deputado->url_foto)
                                        <img src="{{ $deputado->url_foto }}" alt="" loading="lazy" class="size-12 shrink-0 rounded-full bg-stone-200 object-cover dark:bg-stone-800">
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-medium">{{ $deputado->nome }}</p>
                                        <p class="text-sm text-stone-500 dark:text-stone-400">
                                            {{ $deputado->sigla_partido }} · {{ $deputado->sigla_uf }}
                                            @unless ($deputado->em_exercicio)
                                                · fora do exercício
                                            @endunless
                                        </p>
                                    </div>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </div>
    </section>

    <section class="flex flex-col gap-4">
        <div>
            <h2 class="text-xl font-semibold tracking-tight">Movimentações recentes</h2>
            <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                Projetos de lei, propostas de emenda à Constituição e medidas provisórias que andaram por último na Câmara.
            </p>
        </div>

        <div class="grid gap-3">
            @forelse ($this->ultimasProposicoes as $proposicao)
                <x-proposicao-cartao :proposicao="$proposicao" wire:key="proposicao-{{ $proposicao->id }}" />
            @empty
                <p class="text-stone-600 dark:text-stone-400">Ainda não há proposições importadas.</p>
            @endforelse
        </div>
    </section>
</div>
