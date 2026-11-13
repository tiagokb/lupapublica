<?php

use App\Models\Proposicao;
use App\Models\ProposicaoAutor;
use App\Models\Tramitacao;
use App\Models\Votacao;
use App\Models\Voto;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    /**
     * Sim e Não primeiro; as demais opções seguem em ordem alfabética.
     *
     * @var array<string, int>
     */
    private const array ORDEM_DOS_VOTOS = ['Sim' => 0, 'Não' => 1];

    public Proposicao $proposicao;

    /**
     * Quantos passos da tramitação aparecem antes de o visitante pedir o histórico completo.
     */
    public const int PASSOS_VISIVEIS = 8;

    /**
     * Votação cuja lista de deputados está aberta (carregada sob demanda).
     */
    public ?string $votacaoAberta = null;

    public bool $historicoCompleto = false;

    public function render(): mixed
    {
        return $this->view()->title("{$this->proposicao->identificacao()} · Lupa Pública");
    }

    /**
     * Abre ou fecha a lista de votos de uma votação desta proposição.
     */
    public function alternarVotos(string $votacaoId): void
    {
        if ($this->votacaoAberta === $votacaoId) {
            $this->votacaoAberta = null;

            return;
        }

        $this->votacaoAberta = $this->votacoes->contains('id', $votacaoId) ? $votacaoId : null;
    }

    /**
     * Passos da tramitação, do mais recente para o mais antigo.
     *
     * @return Collection<int, Tramitacao>
     */
    #[Computed]
    public function tramitacoes(): Collection
    {
        return $this->proposicao->tramitacoes()
            ->orderByDesc('sequencia')
            ->when(! $this->historicoCompleto, fn ($query) => $query->limit(self::PASSOS_VISIVEIS))
            ->get();
    }

    #[Computed]
    public function totalDeTramitacoes(): int
    {
        return $this->proposicao->tramitacoes()->count();
    }

    /**
     * @return Collection<int, ProposicaoAutor>
     */
    #[Computed]
    public function autores(): Collection
    {
        return $this->proposicao->autores()
            ->with('deputado')
            ->orderBy('ordem_assinatura')
            ->get();
    }

    /**
     * @return Collection<int, Votacao>
     */
    #[Computed]
    public function votacoes(): Collection
    {
        return $this->proposicao->votacoes()
            ->orderByDesc('data')
            ->orderByDesc('data_hora_registro')
            ->orderByDesc('votacoes.id')
            ->get();
    }

    /**
     * Votos por partido em cada votação nominal, agrupados por votação.
     *
     * @return SupportCollection<string, SupportCollection<int, object{sigla_partido: string, sim: int, nao: int, outros: int}>>
     */
    #[Computed]
    public function votosPorPartido(): SupportCollection
    {
        $ids = $this->votacoes->pluck('id');

        if ($ids->isEmpty()) {
            return collect();
        }

        return Voto::query()
            ->whereIn('votacao_id', $ids)
            ->selectRaw("votacao_id, coalesce(sigla_partido, 'Sem partido') as sigla_partido")
            ->selectRaw("sum(case when voto = 'Sim' then 1 else 0 end) as sim")
            ->selectRaw("sum(case when voto = 'Não' then 1 else 0 end) as nao")
            ->selectRaw("sum(case when voto is null or voto not in ('Sim', 'Não') then 1 else 0 end) as outros")
            ->groupBy('votacao_id', 'sigla_partido')
            ->toBase()
            ->get()
            ->map(fn (object $linha): object => (object) [
                'votacao_id' => (string) $linha->votacao_id,
                'sigla_partido' => (string) $linha->sigla_partido,
                'sim' => (int) $linha->sim,
                'nao' => (int) $linha->nao,
                'outros' => (int) $linha->outros,
            ])
            ->sortByDesc(fn (object $linha): int => $linha->sim + $linha->nao + $linha->outros)
            ->groupBy('votacao_id')
            ->map(fn (SupportCollection $partidos): SupportCollection => $partidos->values());
    }

    /**
     * Votos individuais da votação aberta, agrupados pela opção de voto.
     *
     * @return SupportCollection<string, Collection<int, Voto>>
     */
    #[Computed]
    public function votosDaVotacaoAberta(): SupportCollection
    {
        if ($this->votacaoAberta === null) {
            return collect();
        }

        return Voto::query()
            ->where('votacao_id', $this->votacaoAberta)
            ->with('deputado')
            ->get()
            ->sortBy(fn (Voto $voto): string => $voto->deputado->nome ?? '')
            ->groupBy(fn (Voto $voto): string => $voto->voto ?? 'Sem registro')
            ->sortKeysUsing(fn (string $a, string $b): int => [self::ORDEM_DOS_VOTOS[$a] ?? 2, $a] <=> [self::ORDEM_DOS_VOTOS[$b] ?? 2, $b]);
    }

    /**
     * Rejeitada mesmo com mais votos "sim" que "não": faltou o quórum mínimo.
     */
    public function faltouQuorum(Votacao $votacao): bool
    {
        return $votacao->aprovacao === false && $votacao->votos_sim > $votacao->votos_nao;
    }
};
?>

<div class="flex flex-col gap-10">
    <a href="{{ route('home') }}" wire:navigate class="text-sm font-medium text-emerald-700 hover:underline dark:text-emerald-400">← Início</a>

    {{-- Resumo --}}
    <section class="flex flex-col gap-4">
        <div>
            <p class="text-sm text-stone-500 dark:text-stone-400">
                {{ $proposicao->descricao_tipo ?? $proposicao->sigla_tipo }}
                @if ($proposicao->data_apresentacao)
                    · apresentado em {{ $proposicao->data_apresentacao->format('d/m/Y') }}
                @endif
            </p>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">{{ $proposicao->identificacao() }}</h1>
        </div>

        @if ($proposicao->ementa)
            <p class="max-w-3xl text-lg leading-relaxed">{{ $proposicao->ementa }}</p>
        @endif

        @if ($proposicao->ementa_detalhada)
            <p class="max-w-3xl text-stone-600 dark:text-stone-400">{{ $proposicao->ementa_detalhada }}</p>
        @endif

        <div class="flex flex-wrap gap-x-4 gap-y-1 text-sm">
            @if ($proposicao->url_inteiro_teor)
                <a href="{{ $proposicao->url_inteiro_teor }}" target="_blank" rel="noopener" class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">Ler o texto completo</a>
            @endif
            <a href="{{ $proposicao->urlNaCamara() }}" target="_blank" rel="noopener" class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">Ver na Câmara</a>
        </div>
    </section>

    {{-- Situação --}}
    <section class="rounded-xl border border-stone-200 bg-white p-4 dark:border-stone-800 dark:bg-stone-900" aria-labelledby="titulo-situacao">
        <h2 id="titulo-situacao" class="text-sm font-semibold">Onde está agora</h2>
        @if ($proposicao->status_descricao_situacao || $proposicao->status_descricao_tramitacao)
            <p class="mt-2 text-lg font-medium">{{ $proposicao->status_descricao_situacao ?? $proposicao->status_descricao_tramitacao }}</p>
            <dl class="mt-3 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                @if ($proposicao->status_data_hora)
                    <div>
                        <dt class="text-stone-500 dark:text-stone-400">Última movimentação</dt>
                        <dd>{{ $proposicao->status_data_hora->format('d/m/Y') }}@if ($proposicao->status_descricao_tramitacao) · {{ $proposicao->status_descricao_tramitacao }}@endif</dd>
                    </div>
                @endif
                @if ($proposicao->status_sigla_orgao)
                    <div>
                        <dt class="text-stone-500 dark:text-stone-400">Órgão</dt>
                        <dd>{{ $proposicao->status_sigla_orgao === 'PLEN' ? 'Plenário' : $proposicao->status_sigla_orgao }}</dd>
                    </div>
                @endif
                @if ($proposicao->status_regime)
                    <div>
                        <dt class="text-stone-500 dark:text-stone-400">Regime de tramitação</dt>
                        <dd>{{ $proposicao->status_regime }}</dd>
                    </div>
                @endif
                @if ($proposicao->status_apreciacao)
                    <div>
                        <dt class="text-stone-500 dark:text-stone-400">Quem decide</dt>
                        <dd>{{ $proposicao->status_apreciacao }}</dd>
                    </div>
                @endif
            </dl>
            @if ($proposicao->status_despacho)
                <p class="mt-3 text-sm text-stone-600 dark:text-stone-400">{{ $proposicao->status_despacho }}</p>
            @endif
        @else
            <p class="mt-2 text-stone-600 dark:text-stone-400">Situação ainda não disponível.</p>
        @endif
    </section>

    {{-- Linha do tempo --}}
    <section class="flex flex-col gap-4" aria-labelledby="titulo-tramitacao">
        <div>
            <h2 id="titulo-tramitacao" class="text-xl font-semibold tracking-tight">Linha do tempo</h2>
            <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Por onde a proposição passou, do passo mais recente para o mais antigo.</p>
        </div>

        @if ($proposicao->tramitacoes_ate_sequencia === null)
            <p class="text-stone-600 dark:text-stone-400">A linha do tempo desta proposição ainda está sendo carregada. Volte mais tarde.</p>
        @elseif ($this->totalDeTramitacoes === 0)
            <p class="text-stone-600 dark:text-stone-400">A Câmara não informou nenhum passo de tramitação.</p>
        @else
            <ol class="relative flex flex-col gap-5 border-l border-stone-200 pl-5 dark:border-stone-800">
                @foreach ($this->tramitacoes as $passo)
                    <li wire:key="tramitacao-{{ $passo->id }}" class="relative">
                        <span class="absolute top-1.5 -left-[25px] size-2.5 rounded-full bg-emerald-600 ring-4 ring-stone-50 dark:bg-emerald-500 dark:ring-stone-950" aria-hidden="true"></span>
                        <p class="text-xs text-stone-500 dark:text-stone-400">
                            @if ($passo->data_hora)
                                <time datetime="{{ $passo->data_hora->toIso8601String() }}">{{ $passo->data_hora->format('d/m/Y') }}</time>
                            @endif
                            @if ($passo->sigla_orgao)
                                · {{ $passo->sigla_orgao === 'PLEN' ? 'Plenário' : $passo->sigla_orgao }}
                            @endif
                        </p>
                        @if ($passo->descricao_tramitacao)
                            <p class="mt-0.5 font-medium">{{ $passo->descricao_tramitacao }}</p>
                        @endif
                        @if ($passo->despacho)
                            <p class="mt-1 text-sm leading-relaxed text-stone-600 dark:text-stone-400">{{ Str::limit($passo->despacho, 400) }}</p>
                        @endif
                        @if ($passo->url)
                            <a href="{{ $passo->url }}" target="_blank" rel="noopener" class="mt-1 inline-block text-sm font-medium text-emerald-700 hover:underline dark:text-emerald-400">Ver documento</a>
                        @endif
                    </li>
                @endforeach
            </ol>

            @if ($this->totalDeTramitacoes > self::PASSOS_VISIVEIS)
                <button
                    type="button"
                    wire:click="$toggle('historicoCompleto')"
                    class="self-start text-sm font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                >
                    {{ $historicoCompleto ? 'Mostrar só os passos mais recentes' : "Ver o histórico completo ({$this->totalDeTramitacoes} passos)" }}
                </button>
            @endif
        @endif
    </section>

    {{-- Autores --}}
    <section class="flex flex-col gap-3" aria-labelledby="titulo-autores">
        <h2 id="titulo-autores" class="text-xl font-semibold tracking-tight">Quem apresentou</h2>
        @if ($this->autores->isEmpty())
            <p class="text-stone-600 dark:text-stone-400">Autoria não informada.</p>
        @else
            <ul class="flex flex-wrap gap-2">
                @foreach ($this->autores as $autor)
                    <li wire:key="autor-{{ $autor->id }}">
                        @if ($autor->deputado)
                            <a href="{{ route('deputados.show', $autor->deputado) }}" wire:navigate class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-white py-1 pr-3 pl-1 text-sm hover:border-emerald-600 dark:border-stone-800 dark:bg-stone-900 dark:hover:border-emerald-500">
                                @if ($autor->deputado->url_foto)
                                    <img src="{{ $autor->deputado->url_foto }}" alt="" loading="lazy" class="size-7 rounded-full bg-stone-200 object-cover dark:bg-stone-800">
                                @endif
                                <span class="font-medium">{{ $autor->nome }}</span>
                                <span class="text-stone-500 dark:text-stone-400">{{ $autor->sigla_partido ?? $autor->deputado->sigla_partido }}-{{ $autor->sigla_uf ?? $autor->deputado->sigla_uf }}</span>
                            </a>
                        @else
                            <span class="inline-flex items-center gap-2 rounded-full border border-stone-200 bg-white px-3 py-1 text-sm dark:border-stone-800 dark:bg-stone-900">
                                <span class="font-medium">{{ $autor->nome }}</span>
                                @if ($autor->sigla_partido)
                                    <span class="text-stone-500 dark:text-stone-400">{{ $autor->sigla_partido }}-{{ $autor->sigla_uf }}</span>
                                @elseif ($autor->tipo)
                                    <span class="text-stone-500 dark:text-stone-400">{{ $autor->tipo }}</span>
                                @endif
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    {{-- Votações --}}
    <section class="flex flex-col gap-4" aria-labelledby="titulo-votacoes">
        <div>
            <h2 id="titulo-votacoes" class="text-xl font-semibold tracking-tight">Votações</h2>
            <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Da mais recente para a mais antiga. Nas votações nominais, dá para ver como cada partido e cada deputado votou.</p>
        </div>

        @forelse ($this->votacoes as $votacao)
            @php($partidos = $this->votosPorPartido->get($votacao->id))
            <article wire:key="votacao-{{ $votacao->id }}" class="rounded-xl border border-stone-200 bg-white p-4 dark:border-stone-800 dark:bg-stone-900">
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    @if ($votacao->aprovacao !== null)
                        <span @class([
                            'rounded-full px-2.5 py-0.5 text-xs font-semibold',
                            'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300' => $votacao->aprovacao,
                            'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-300' => ! $votacao->aprovacao,
                        ])>{{ $votacao->aprovacao ? 'Aprovada' : 'Rejeitada' }}</span>
                    @endif
                    <span class="text-sm text-stone-500 dark:text-stone-400">
                        {{ $votacao->data->format('d/m/Y') }} · {{ $votacao->sigla_orgao === 'PLEN' ? 'Plenário' : $votacao->sigla_orgao }}
                    </span>
                </div>

                @if ($votacao->descricao)
                    <p class="mt-2 text-sm leading-relaxed">{{ $votacao->descricao }}</p>
                @endif

                @if ($votacao->votos_sim + $votacao->votos_nao + $votacao->votos_outros > 0)
                    <p class="mt-3 text-sm font-medium tabular-nums">
                        <span class="text-emerald-700 dark:text-emerald-400">{{ $votacao->votos_sim }} sim</span>
                        · <span class="text-rose-700 dark:text-rose-400">{{ $votacao->votos_nao }} não</span>
                        @if ($votacao->votos_outros > 0)
                            · <span class="text-stone-500 dark:text-stone-400">{{ $votacao->votos_outros }} outros</span>
                        @endif
                    </p>
                @else
                    <p class="mt-3 text-xs text-stone-500 dark:text-stone-400">Votação simbólica: sem registro de voto individual.</p>
                @endif

                @if ($this->faltouQuorum($votacao))
                    <p class="mt-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                        Teve mais votos “sim” que “não”, mas não alcançou o mínimo exigido.
                        Leis complementares precisam de 257 votos favoráveis e mudanças na Constituição precisam de 308, não apenas da maioria dos presentes.
                    </p>
                @endif

                @if ($partidos && $partidos->isNotEmpty())
                    <div class="mt-4 overflow-x-auto">
                        <table class="w-full text-sm tabular-nums">
                            <caption class="sr-only">Votos por partido</caption>
                            <thead>
                                <tr class="text-left text-xs text-stone-500 dark:text-stone-400">
                                    <th scope="col" class="py-1 pr-3 font-medium">Partido</th>
                                    <th scope="col" class="px-3 py-1 text-right font-medium">Sim</th>
                                    <th scope="col" class="px-3 py-1 text-right font-medium">Não</th>
                                    <th scope="col" class="py-1 pl-3 text-right font-medium">Outros</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 dark:divide-stone-800">
                                @foreach ($partidos as $partido)
                                    <tr wire:key="votacao-{{ $votacao->id }}-partido-{{ $partido->sigla_partido }}">
                                        <th scope="row" class="py-1 pr-3 text-left font-medium">{{ $partido->sigla_partido }}</th>
                                        <td class="px-3 py-1 text-right">{{ $partido->sim ?: '–' }}</td>
                                        <td class="px-3 py-1 text-right">{{ $partido->nao ?: '–' }}</td>
                                        <td class="py-1 pl-3 text-right">{{ $partido->outros ?: '–' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <button
                        type="button"
                        wire:click="alternarVotos('{{ $votacao->id }}')"
                        aria-expanded="{{ $votacaoAberta === $votacao->id ? 'true' : 'false' }}"
                        class="mt-3 text-sm font-medium text-emerald-700 hover:underline dark:text-emerald-400"
                    >
                        {{ $votacaoAberta === $votacao->id ? 'Esconder os deputados' : 'Ver como cada deputado votou' }}
                    </button>

                    @if ($votacaoAberta === $votacao->id)
                        <div class="mt-3 flex flex-col gap-4" wire:loading.class="opacity-50" wire:target="alternarVotos">
                            @foreach ($this->votosDaVotacaoAberta as $opcao => $votos)
                                <div wire:key="votacao-{{ $votacao->id }}-opcao-{{ $opcao }}">
                                    <h3 class="flex items-center gap-2 text-sm font-semibold">
                                        <x-voto :voto="$opcao === 'Sem registro' ? null : $opcao" />
                                        <span class="tabular-nums">{{ $votos->count() }}</span>
                                    </h3>
                                    <ul class="mt-2 grid gap-x-4 gap-y-1 text-sm sm:grid-cols-2 lg:grid-cols-3">
                                        @foreach ($votos as $voto)
                                            <li wire:key="voto-{{ $voto->id }}" class="truncate">
                                                @if ($voto->deputado)
                                                    <a href="{{ route('deputados.show', $voto->deputado) }}" wire:navigate class="hover:underline">{{ $voto->deputado->nome }}</a>
                                                @else
                                                    Deputado nº {{ $voto->deputado_id }}
                                                @endif
                                                <span class="text-stone-500 dark:text-stone-400">{{ $voto->sigla_partido }}-{{ $voto->sigla_uf }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endif
            </article>
        @empty
            <p class="text-stone-600 dark:text-stone-400">Esta proposição ainda não foi votada.</p>
        @endforelse
    </section>
</div>
