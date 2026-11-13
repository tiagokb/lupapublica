<?php

namespace App\Models;

use Database\Factories\PartidoFactory;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Partido político com representação na Câmara (id da API de Dados Abertos).
 *
 * @property int $id
 * @property string $sigla
 * @property string $nome
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Table(name: 'partidos', incrementing: false)]
class Partido extends Model
{
    /** @use HasFactory<PartidoFactory> */
    use HasFactory;
}
