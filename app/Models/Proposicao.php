<?php

namespace App\Models;

use Database\Factories\ProposicaoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Proposição (PL, PEC, MPV etc.). Os campos `status_*` são o último passo da tramitação.
 *
 * `sincronizada_em` nulo indica um registro parcial, criado a partir de uma votação,
 * que ainda precisa ser completado pela API.
 *
 * @property int $id
 * @property string $sigla_tipo
 * @property int $numero
 * @property int $ano
 * @property string|null $descricao_tipo
 * @property string|null $ementa
 * @property string|null $ementa_detalhada
 * @property string|null $keywords
 * @property Carbon|null $data_apresentacao
 * @property string|null $url_inteiro_teor
 * @property Carbon|null $status_data_hora
 * @property int|null $status_sequencia
 * @property string|null $status_sigla_orgao
 * @property string|null $status_regime
 * @property string|null $status_descricao_tramitacao
 * @property string|null $status_descricao_situacao
 * @property string|null $status_despacho
 * @property string|null $status_apreciacao
 * @property Carbon|null $sincronizada_em
 * @property int|null $tramitacoes_ate_sequencia
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'proposicoes', incrementing: false)]
class Proposicao extends Model
{
    /** @use HasFactory<ProposicaoFactory> */
    use HasFactory;

    /**
     * Tipos que mudam leis ou a Constituição. Os demais (requerimentos,
     * indicações etc.) são rotina interna e ficam fora dos destaques do site.
     *
     * @var list<string>
     */
    public const array TIPOS_PRINCIPAIS = ['PL', 'PLP', 'PEC', 'MPV', 'PDL'];

    /**
     * @return HasMany<ProposicaoAutor, $this>
     */
    public function autores(): HasMany
    {
        return $this->hasMany(ProposicaoAutor::class);
    }

    /**
     * @return HasMany<Tramitacao, $this>
     */
    public function tramitacoes(): HasMany
    {
        return $this->hasMany(Tramitacao::class);
    }

    /**
     * @return BelongsToMany<Votacao, $this>
     */
    public function votacoes(): BelongsToMany
    {
        return $this->belongsToMany(Votacao::class, 'votacao_proposicao')->withTimestamps();
    }

    /**
     * @param  Builder<Proposicao>  $query
     * @return Builder<Proposicao>
     */
    #[Scope]
    protected function principais(Builder $query): Builder
    {
        return $query->whereIn('sigla_tipo', self::TIPOS_PRINCIPAIS);
    }

    /**
     * Proposições cuja linha do tempo nunca foi baixada ou ficou para trás do
     * último passo informado pela Câmara.
     *
     * @param  Builder<Proposicao>  $query
     * @return Builder<Proposicao>
     */
    #[Scope]
    protected function comTramitacaoDesatualizada(Builder $query): Builder
    {
        return $query->where(function (Builder $query): void {
            $query->whereNull('tramitacoes_ate_sequencia')
                ->orWhereColumn('tramitacoes_ate_sequencia', '<', 'status_sequencia');
        });
    }

    /**
     * Página da proposição no portal da Câmara.
     */
    public function urlNaCamara(): string
    {
        return "https://www.camara.leg.br/propostas-legislativas/{$this->id}";
    }

    /**
     * Proposições que precisam ser buscadas na API: as parciais (criadas a partir
     * de uma votação) e as anteriores aos arquivos importados que foram votadas
     * depois da última sincronização.
     *
     * @param  Builder<Proposicao>  $query
     * @return Builder<Proposicao>
     */
    #[Scope]
    protected function pendentesDeComplemento(Builder $query, int $anoInicialDosArquivos): Builder
    {
        return $query->where(function (Builder $query) use ($anoInicialDosArquivos): void {
            $query->whereNull('sincronizada_em')
                ->orWhere(function (Builder $query) use ($anoInicialDosArquivos): void {
                    $query->where('ano', '<', $anoInicialDosArquivos)
                        ->whereHas('votacoes', function (Builder $query): void {
                            $query->whereColumn('votacoes.data', '>', 'proposicoes.sincronizada_em');
                        });
                });
        });
    }

    /**
     * Identificação usada pela Câmara, por exemplo "PL 2475/2025".
     */
    public function identificacao(): string
    {
        return "{$this->sigla_tipo} {$this->numero}/{$this->ano}";
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_apresentacao' => 'datetime',
            'status_data_hora' => 'datetime',
            'sincronizada_em' => 'datetime',
        ];
    }
}
