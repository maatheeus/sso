<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GroupInforgeneses extends Model
{
    protected $table = 'grupo_infor';
    protected $fillable = [
        'nome_fantasia',
        'razao_social',
        'cnpj',
        'endereco',
        'bairro',
        'cidade',
        'uf',
        'cep',
        'complemento',
        'telefone1',
        'telefone2',
        'nome_responsavel',
        'email',
        'site',
        'mac',
        'status',
    ];
    public $timestamps = false;

    protected static function booted(): void
    {
        static::created(fn() => cache()->forget('group_inforgeneses_all'));
        static::updated(fn() => cache()->forget('group_inforgeneses_all'));
        static::deleted(fn() => cache()->forget('group_inforgeneses_all'));
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'grupo_id');
    }
}
