<?php

namespace App\Models;

use App\Support\BuscaSemAcento;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produto extends Model
{
    protected $fillable = ['nome', 'ncm_codigo'];

    protected $hidden = ['nome_busca'];

    /** Mantém nome_busca sincronizado sempre que o nome muda. */
    protected function nome(): Attribute
    {
        return Attribute::set(fn ($valor) => [
            'nome' => $valor,
            'nome_busca' => BuscaSemAcento::normalizar((string) $valor),
        ]);
    }

    public function ncm(): BelongsTo
    {
        return $this->belongsTo(Ncm::class, 'ncm_codigo', 'codigo');
    }

    /** NCM formatado: 0101.21.00 */
    public function getNcmFormatadoAttribute(): string
    {
        $c = $this->ncm_codigo;

        return substr($c, 0, 4).'.'.substr($c, 4, 2).'.'.substr($c, 6, 2);
    }
}
