<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InformativeType extends Model
{
    protected $table = 'tipo_informativo';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'descricao',
        'sigla',
        'status',
        'created',
    ];
}
