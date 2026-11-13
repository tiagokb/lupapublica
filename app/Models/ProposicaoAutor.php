<?php

namespace App\Models;

use Database\Factories\ProposicaoAutorFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Autor de uma proposição: deputado, comissão, Senado, Executivo etc.
 *
 * @property int $id
 * @property int $proposicao_id
 * @property int $ordem_assinatura
 * @property int|null $deputado_id
 * @property string $nome
 * @property string|null $tipo
 * @property string|null $sigla_partido
 * @property string|null $sigla_uf
 * @property bool $proponente
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'proposicao_autores')]
class ProposicaoAutor extends Model
{
    /** @use HasFactory<ProposicaoAutorFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Proposicao, $this>
     */
    public function proposicao(): BelongsTo
    {
        return $this->belongsTo(Proposicao::class);
    }

    /**
     * @return BelongsTo<Deputado, $this>
     */
    public function deputado(): BelongsTo
    {
        return $this->belongsTo(Deputado::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proponente' => 'boolean',
        ];
    }
}
