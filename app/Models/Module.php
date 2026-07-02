<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Module extends Model
{
    protected $table = 'acl_modulos';

    protected $fillable = ['slug', 'nome', 'ordem'];

    public function screens(): HasMany
    {
        return $this->hasMany(Screen::class, 'modulo_id')->orderBy('ordem');
    }
}
