<?php

namespace App\Models;

use App\Support\BuscaSemAcento;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Ncm extends Model
{
    protected $fillable = ['codigo', 'descricao'];

    protected $hidden = ['descricao_busca'];

    /** Mantém descricao_busca sincronizada sempre que a descrição muda. */
    protected function descricao(): Attribute
    {
        return Attribute::set(fn ($valor) => [
            'descricao' => $valor,
            'descricao_busca' => BuscaSemAcento::normalizar((string) $valor),
        ]);
    }

    public $timestamps = false;
}
