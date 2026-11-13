<?php

namespace App\Models;

use Database\Factories\DespesaFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Despesa paga pela Cota para o Exercício da Atividade Parlamentar.
 *
 * `deputado_id` é nulo para gastos de lideranças e outros órgãos.
 *
 * @property int $id
 * @property int|null $deputado_id
 * @property int $ano
 * @property int $mes
 * @property string $tipo_despesa
 * @property string|null $fornecedor
 * @property string|null $cnpj_cpf_fornecedor
 * @property Carbon|null $data_emissao
 * @property string $valor_documento
 * @property string $valor_glosa
 * @property string $valor_liquido
 * @property int|null $id_documento
 * @property string|null $url_documento
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'despesas')]
class Despesa extends Model
{
    /** @use HasFactory<DespesaFactory> */
    use HasFactory;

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
            'data_emissao' => 'datetime',
            'valor_documento' => 'decimal:2',
            'valor_glosa' => 'decimal:2',
            'valor_liquido' => 'decimal:2',
        ];
    }
}
