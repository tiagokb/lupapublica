<?php

namespace App\Models;

use App\Enums\ArquivoCamara;
use Database\Factories\ArquivoSincronizadoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Controle de versão de cada arquivo anual da Câmara já importado.
 *
 * `etag`, `last_modified` e `tamanho` só são gravados depois de uma importação
 * bem-sucedida, para que uma falha no meio do caminho force uma nova tentativa.
 *
 * @property int $id
 * @property ArquivoCamara $arquivo
 * @property int $ano
 * @property string $url
 * @property string|null $etag
 * @property string|null $last_modified
 * @property int|null $tamanho
 * @property int|null $linhas_importadas
 * @property Carbon|null $verificado_em
 * @property Carbon|null $importado_em
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'arquivos_sincronizados')]
#[Fillable(['arquivo', 'ano', 'url'])]
class ArquivoSincronizado extends Model
{
    /** @use HasFactory<ArquivoSincronizadoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'arquivo' => ArquivoCamara::class,
            'verificado_em' => 'datetime',
            'importado_em' => 'datetime',
        ];
    }
}
