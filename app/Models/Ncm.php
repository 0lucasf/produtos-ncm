<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ncm extends Model
{
    protected $fillable = ['codigo', 'descricao'];

    public $timestamps = false;
}
