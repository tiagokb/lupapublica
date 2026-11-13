<?php

use App\Models\Deputado;
use App\Models\Despesa;
use App\Models\Proposicao;
use App\Models\ProposicaoAutor;
use App\Models\Votacao;
use App\Models\Voto;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Number;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public Deputado $deputado;

    /**
     * Ano exibido na seção de gastos. Nulo mostra o ano mais recente com despesas.
     */
    #[Url(except: null)]
    public ?int $ano = null;

    public function render(): mixed
    {
        return $this->view()->title("{$this->deputado->nome} ({$this->deputado->sigla_partido}-{$this->deputado->sigla_uf}) · Lupa Pública");
    }

    /**
     * Votos nominais do deputado, da votação mais recente para a mais antiga.
     *
     * @return LengthAwarePaginator<int, Voto>
     */
    #[Computed]
    public function votos(): LengthAwarePaginator
    {
        return Voto::query()
            ->whereBelongsTo($this->deputado)
            ->with(['votacao.proposicoes'])
            ->orderByDesc(Votacao::query()->select('data')->whereColumn('votacoes.id', 'votos.votacao_id'))
            ->orderByDesc('data_hora_voto')
            ->orderByDesc('id')
            ->paginate(10, pageName: 'votos');
    }

    /**
     * Quantidade de votos por opção (Sim, Não, Abstenção...).
     *
     * @return SupportCollection<string, int>
     */
    #[Computed]
    public function resumoDosVotos(): SupportCollection
    {
        return Voto::query()
            ->whereBelongsTo($this->deputado)
            ->selectRaw('voto, count(*) as total')
            ->groupBy('voto')
            ->orderByDesc('total')
            ->pluck('total', 'voto')
            ->map(fn (mixed $total): int => (int) $total);
    }

    /**
     * Projetos de lei e afins dos quais o deputado é autor ou coautor.
     *
     * @return Collection<int, Proposicao>
     */
    #[Computed]
    public function autorias(): Collection
    {
        return $this->consultaDeAutorias()
            ->orderByDesc('data_apresentacao')
            ->orderByDesc('id')
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function totalDeAutorias(): int
    {
        return $this->consultaDeAutorias()->count();
    }

    /**
     * @return SupportCollection<int, int>
     */
    #[Computed]
    public function anosComDespesas(): SupportCollection
    {
        return Despesa::query()
            ->whereBelongsTo($this->deputado)
            ->distinct()
            ->orderByDesc('ano')
            ->pluck('ano')
            ->map(fn (mixed $ano): int => (int) $ano);
    }

    /**
     * O ano pedido na URL, se houver despesas nele, ou o mais recente.
     */
    #[Computed]
    public function anoDasDespesas(): ?int
    {
        if ($this->ano !== null && $this->anosComDespesas->contains($this->ano)) {
            return $this->ano;
        }

        return $this->anosComDespesas->first();
    }

    /**
     * @return SupportCollection<int, object{tipo_despesa: string, total: float, notas: int}>
     */
    #[Computed]
    public function despesasPorCategoria(): SupportCollection
    {
        return $this->consultaDeDespesasDoAno()
            ->selectRaw('tipo_despesa, sum(valor_liquido) as total, count(*) as notas')
            ->groupBy('tipo_despesa')
            ->orderByDesc('total')
            ->toBase()
            ->get()
            ->map(fn (object $linha): object => (object) [
                'tipo_despesa' => (string) $linha->tipo_despesa,
                'total' => (float) $linha->total,
                'notas' => (int) $linha->notas,
            ]);
    }

    /**
     * Total gasto em cada mês do ano (1 a 12), com zero nos meses sem despesas.
     *
     * @return SupportCollection<int, float>
     */
    #[Computed]
    public function despesasPorMes(): SupportCollection
    {
        $totais = $this->consultaDeDespesasDoAno()
            ->selectRaw('mes, sum(valor_liquido) as total')
            ->groupBy('mes')
            ->pluck('total', 'mes');

        return collect(range(1, 12))->mapWithKeys(fn (int $mes): array => [$mes => (float) ($totais[$mes] ?? 0)]);
    }

    /**
     * @return Collection<int, Despesa>
     */
    #[Computed]
    public function maioresDespesas(): Collection
    {
        return $this->consultaDeDespesasDoAno()
            ->orderByDesc('valor_liquido')
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }

    public function formatarReais(float|string $valor): string
    {
        return (string) Number::currency((float) $valor, in: 'BRL', locale: 'pt_BR');
    }

    /**
     * @return Builder<Proposicao>
     */
    private function consultaDeAutorias(): Builder
    {
        return Proposicao::query()
            ->principais()
            ->whereIn('id', ProposicaoAutor::query()->select('proposicao_id')->whereBelongsTo($this->deputado));
    }

    /**
     * @return Builder<Despesa>
     */
    private function consultaDeDespesasDoAno(): Builder
    {
        return Despesa::query()
            ->whereBelongsTo($this->deputado)
            ->where('ano', $this->anoDasDespesas ?? 0);
    }
};
?>

<div class="flex flex-col gap-10">
    <a href="{{ route('home') }}" wire:navigate class="text-sm font-medium text-emerald-700 hover:underline dark:text-emerald-400">← Buscar outro deputado</a>

    {{-- Perfil --}}
    <section class="flex flex-col gap-5 sm:flex-row sm:items-center">
        @if ($deputado->url_foto)
            <img src="{{ $deputado->url_foto }}" alt="Foto de {{ $deputado->nome }}" class="size-28 rounded-2xl bg-stone-200 object-cover dark:bg-stone-800">
        @endif
        <div class="flex flex-col gap-2">
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ $deputado->nome }}</h1>
            <p class="text-stone-600 dark:text-stone-400">
                Deputado(a) federal · {{ $deputado->sigla_partido }} · {{ $deputado->sigla_uf }}
            </p>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                @if ($deputado->em_exercicio)
                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">Em exercício</span>
                @else
                    <span class="rounded-full bg-stone-200 px-2.5 py-0.5 text-xs font-semibold text-stone-700 dark:bg-stone-800 dark:text-stone-300">Fora do exercício</span>
                @endif
                <a href="{{ $deputado->urlNaCamara() }}" target="_blank" rel="noopener" class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">Página na Câmara</a>
                @if ($deputado->email)
                    <a href="mailto:{{ $deputado->email }}" class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">{{ $deputado->email }}</a>
                @endif
            </div>
        </div>
    </section>

    {{-- Votações --}}
    <section class="flex flex-col gap-4" aria-labelledby="titulo-votacoes">
        <div>
            <h2 id="titulo-votacoes" class="text-xl font-semibold tracking-tight">Como votou</h2>
            <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Votações nominais (com registro de cada voto) desta legislatura.</p>
        </div>

        @if ($this->resumoDosVotos->isNotEmpty())
            <dl class="flex flex-wrap gap-2">
                @foreach ($this->resumoDosVotos as $opcao => $total)
                    <div wire:key="resumo-{{ $opcao ?: 'sem-registro' }}" class="flex items-center gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 dark:border-stone-800 dark:bg-stone-900">
                        <dt><x-voto :voto="$opcao ?: null" /></dt>
                        <dd class="text-sm font-semibold tabular-nums">{{ Number::format($total, locale: 'pt_BR') }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif

        <ul class="flex flex-col gap-3">
            @forelse ($this->votos as $voto)
                <li wire:key="voto-{{ $voto->id }}" class="rounded-xl border border-stone-200 bg-white p-4 dark:border-stone-800 dark:bg-stone-900">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs text-stone-500 dark:text-stone-400">
                                {{ $voto->votacao?->data->format('d/m/Y') }}
                                @if ($voto->votacao?->sigla_orgao)
                                    · {{ $voto->votacao->sigla_orgao === 'PLEN' ? 'Plenário' : $voto->votacao->sigla_orgao }}
                                @endif
                                @if ($voto->votacao?->aprovacao !== null)
                                    · {{ $voto->votacao->aprovacao ? 'Aprovada' : 'Rejeitada' }}
                                @endif
                                @if ($voto->votacao && ($voto->votacao->votos_sim + $voto->votacao->votos_nao) > 0)
                                    ({{ $voto->votacao->votos_sim }} sim × {{ $voto->votacao->votos_nao }} não)
                                @endif
                            </p>
                            @foreach ($voto->votacao?->proposicoes ?? [] as $proposicao)
                                <p wire:key="voto-{{ $voto->id }}-proposicao-{{ $proposicao->id }}" class="mt-1 font-medium">
                                    <a href="{{ $proposicao->urlNaCamara() }}" target="_blank" rel="noopener" class="hover:underline">{{ $proposicao->identificacao() }}</a>
                                    @if ($proposicao->ementa)
                                        <span class="font-normal text-stone-600 dark:text-stone-400">· {{ Str::limit($proposicao->ementa, 160) }}</span>
                                    @endif
                                </p>
                            @endforeach
                            @if ($voto->votacao?->descricao)
                                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">{{ Str::limit($voto->votacao->descricao, 240) }}</p>
                            @endif
                        </div>
                        <x-voto :voto="$voto->voto" />
                    </div>
                </li>
            @empty
                <li class="text-stone-600 dark:text-stone-400">Nenhum voto nominal registrado.</li>
            @endforelse
        </ul>

        {{ $this->votos->links(data: ['scrollTo' => '#titulo-votacoes']) }}
    </section>

    {{-- Proposições --}}
    <section class="flex flex-col gap-4" aria-labelledby="titulo-autorias">
        <div>
            <h2 id="titulo-autorias" class="text-xl font-semibold tracking-tight">O que propôs</h2>
            <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">
                Projetos de lei, PECs e afins de autoria ou coautoria
                ({{ Number::format($this->totalDeAutorias, locale: 'pt_BR') }} no total; mostrando os mais recentes).
            </p>
        </div>

        <div class="grid gap-3">
            @forelse ($this->autorias as $proposicao)
                <x-proposicao-cartao :proposicao="$proposicao" wire:key="autoria-{{ $proposicao->id }}" />
            @empty
                <p class="text-stone-600 dark:text-stone-400">Nenhuma proposição de autoria encontrada.</p>
            @endforelse
        </div>
    </section>

    {{-- Gastos --}}
    <section class="flex flex-col gap-4" aria-labelledby="titulo-gastos">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="titulo-gastos" class="text-xl font-semibold tracking-tight">Quanto gastou da cota parlamentar</h2>
                <p class="mt-1 text-sm text-stone-600 dark:text-stone-400">Verba para despesas do mandato, como passagens, aluguel de escritório e divulgação.</p>
            </div>
            @if ($this->anosComDespesas->isNotEmpty())
                <label class="flex items-center gap-2 text-sm">
                    <span class="text-stone-600 dark:text-stone-400">Ano</span>
                    <select wire:model.live="ano" class="rounded-lg border border-stone-300 bg-white px-3 py-1.5 dark:border-stone-700 dark:bg-stone-900">
                        @foreach ($this->anosComDespesas as $opcaoDeAno)
                            <option wire:key="ano-{{ $opcaoDeAno }}" value="{{ $opcaoDeAno }}" @selected($opcaoDeAno === $this->anoDasDespesas)>{{ $opcaoDeAno }}</option>
                        @endforeach
                    </select>
                </label>
            @endif
        </div>

        @if ($this->anoDasDespesas === null)
            <p class="text-stone-600 dark:text-stone-400">Nenhuma despesa registrada.</p>
        @else
            @php
                $totalDoAno = $this->despesasPorCategoria->sum('total');
                $maiorMes = max($this->despesasPorMes->max(), 1);
            @endphp

            <p class="text-3xl font-semibold tabular-nums">
                {{ $this->formatarReais($totalDoAno) }}
                <span class="text-base font-normal text-stone-500 dark:text-stone-400">em {{ $this->anoDasDespesas }}</span>
            </p>

            <div class="rounded-xl border border-stone-200 bg-white p-4 dark:border-stone-800 dark:bg-stone-900">
                <h3 class="text-sm font-semibold">Por mês</h3>
                <ol class="mt-4 grid h-40 grid-cols-12 items-end gap-1 sm:gap-2" aria-label="Gastos por mês em {{ $this->anoDasDespesas }}">
                    @foreach ($this->despesasPorMes as $mes => $totalDoMes)
                        @php($nomeDoMes = now()->setDate($this->anoDasDespesas, $mes, 1)->translatedFormat('M'))
                        <li wire:key="mes-{{ $mes }}" class="flex h-full flex-col justify-end gap-1" title="{{ $nomeDoMes }}: {{ $this->formatarReais($totalDoMes) }}">
                            <span class="sr-only">{{ $nomeDoMes }}: {{ $this->formatarReais($totalDoMes) }}</span>
                            <div class="w-full rounded-t bg-emerald-600 dark:bg-emerald-500" style="height: {{ round($totalDoMes / $maiorMes * 100, 1) }}%"></div>
                            <span class="text-center text-[10px] text-stone-500 sm:text-xs dark:text-stone-400" aria-hidden="true">{{ $nomeDoMes }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>

            <div class="rounded-xl border border-stone-200 bg-white p-4 dark:border-stone-800 dark:bg-stone-900">
                <h3 class="text-sm font-semibold">Por categoria</h3>
                <ul class="mt-3 flex flex-col gap-3">
                    @foreach ($this->despesasPorCategoria as $categoria)
                        <li wire:key="categoria-{{ md5($categoria->tipo_despesa) }}">
                            <div class="flex items-baseline justify-between gap-3 text-sm">
                                <span>{{ Str::of($categoria->tipo_despesa)->lower()->ucfirst()->rtrim('.') }}</span>
                                <span class="shrink-0 font-semibold tabular-nums">{{ $this->formatarReais($categoria->total) }}</span>
                            </div>
                            <div class="mt-1 h-2 rounded-full bg-stone-100 dark:bg-stone-800">
                                <div class="h-2 rounded-full bg-emerald-600 dark:bg-emerald-500" style="width: {{ $totalDoAno > 0 ? round($categoria->total / $totalDoAno * 100, 1) : 0 }}%"></div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="rounded-xl border border-stone-200 bg-white p-4 dark:border-stone-800 dark:bg-stone-900">
                <h3 class="text-sm font-semibold">Maiores despesas do ano</h3>
                <ul class="mt-3 divide-y divide-stone-100 text-sm dark:divide-stone-800">
                    @foreach ($this->maioresDespesas as $despesa)
                        <li wire:key="despesa-{{ $despesa->id }}" class="flex items-start justify-between gap-3 py-2">
                            <div class="min-w-0">
                                <p class="truncate font-medium">{{ $despesa->fornecedor ?? 'Fornecedor não informado' }}</p>
                                <p class="text-xs text-stone-500 dark:text-stone-400">
                                    {{ Str::of($despesa->tipo_despesa)->lower()->ucfirst()->rtrim('.') }}
                                    @if ($despesa->data_emissao)
                                        · {{ $despesa->data_emissao->format('d/m/Y') }}
                                    @endif
                                    @if ($despesa->url_documento)
                                        · <a href="{{ $despesa->url_documento }}" target="_blank" rel="noopener" class="font-medium text-emerald-700 hover:underline dark:text-emerald-400">ver nota</a>
                                    @endif
                                </p>
                            </div>
                            <span class="shrink-0 font-semibold tabular-nums">{{ $this->formatarReais($despesa->valor_liquido) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </section>
</div>
