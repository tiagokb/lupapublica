<?php

namespace App\Models;

use Database\Factories\TramitacaoFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Um passo da tramitação de uma proposição (despacho, parecer, votação, envio ao Senado...).
 *
 * @property int $id
 * @property int $proposicao_id
 * @property int $sequencia
 * @property Carbon|null $data_hora
 * @property string|null $sigla_orgao
 * @property string|null $descricao_tramitacao
 * @property string|null $descricao_situacao
 * @property string|null $despacho
 * @property string|null $regime
 * @property string|null $url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'tramitacoes')]
class Tramitacao extends Model
{
    /** @use HasFactory<TramitacaoFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Proposicao, $this>
     */
    public function proposicao(): BelongsTo
    {
        return $this->belongsTo(Proposicao::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'data_hora' => 'datetime',
        ];
    }
}
