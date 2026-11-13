<?php

namespace App\Models;

use Database\Factories\VotoFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Voto de um deputado numa votação nominal. Partido e UF são os da data do voto.
 *
 * @property int $id
 * @property string $votacao_id
 * @property int $deputado_id
 * @property string|null $voto
 * @property Carbon|null $data_hora_voto
 * @property string|null $sigla_partido
 * @property string|null $sigla_uf
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'votos')]
class Voto extends Model
{
    /** @use HasFactory<VotoFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Votacao, $this>
     */
    public function votacao(): BelongsTo
    {
        return $this->belongsTo(Votacao::class);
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
            'data_hora_voto' => 'datetime',
        ];
    }
}
