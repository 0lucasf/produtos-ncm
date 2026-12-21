<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Produto extends Model
{
    protected $fillable = ['nome', 'ncm_codigo'];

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
