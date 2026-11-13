<?php

namespace App\Models;

use Database\Factories\DeputadoFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Deputado federal da legislatura atual (id da API de Dados Abertos).
 *
 * @property int $id
 * @property string $nome
 * @property string $nome_busca
 * @property string|null $sigla_partido
 * @property string|null $sigla_uf
 * @property int $id_legislatura
 * @property string|null $url_foto
 * @property string|null $email
 * @property bool $em_exercicio
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'deputados', incrementing: false)]
class Deputado extends Model
{
    /** @use HasFactory<DeputadoFactory> */
    use HasFactory;

    /**
     * Forma normalizada de um nome para busca: sem acentos e em minúsculas.
     */
    public static function normalizarParaBusca(string $nome): string
    {
        return Str::of($nome)->ascii()->lower()->squish()->value();
    }

    /**
     * Deputados cujo nome contém o termo, ignorando acentos e maiúsculas.
     *
     * @param  Builder<Deputado>  $query
     * @return Builder<Deputado>
     */
    #[Scope]
    protected function buscarPorNome(Builder $query, string $termo): Builder
    {
        return $query->where('nome_busca', 'like', '%'.self::normalizarParaBusca($termo).'%');
    }

    /**
     * Página do deputado no portal da Câmara.
     */
    public function urlNaCamara(): string
    {
        return "https://www.camara.leg.br/deputados/{$this->id}";
    }

    /**
     * @return HasMany<Voto, $this>
     */
    public function votos(): HasMany
    {
        return $this->hasMany(Voto::class);
    }

    /**
     * @return HasMany<Despesa, $this>
     */
    public function despesas(): HasMany
    {
        return $this->hasMany(Despesa::class);
    }

    /**
     * @return HasMany<ProposicaoAutor, $this>
     */
    public function autorias(): HasMany
    {
        return $this->hasMany(ProposicaoAutor::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'em_exercicio' => 'boolean',
        ];
    }
}
