<?php

namespace App\Models;

use Database\Factories\VotacaoFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Votação em plenário ou comissão. Só as nominais têm votos individuais.
 *
 * @property string $id
 * @property Carbon $data
 * @property Carbon|null $data_hora_registro
 * @property int|null $id_orgao
 * @property string|null $sigla_orgao
 * @property int|null $id_evento
 * @property bool|null $aprovacao
 * @property int $votos_sim
 * @property int $votos_nao
 * @property int $votos_outros
 * @property string|null $descricao
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'votacoes', keyType: 'string', incrementing: false)]
class Votacao extends Model
{
    /** @use HasFactory<VotacaoFactory> */
    use HasFactory;

    /**
     * @return HasMany<Voto, $this>
     */
    public function votos(): HasMany
    {
        return $this->hasMany(Voto::class);
    }

    /**
     * @return BelongsToMany<Proposicao, $this>
     */
    public function proposicoes(): BelongsToMany
    {
        return $this->belongsToMany(Proposicao::class, 'votacao_proposicao')->withTimestamps();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data' => 'date',
            'data_hora_registro' => 'datetime',
            'aprovacao' => 'boolean',
        ];
    }
}
