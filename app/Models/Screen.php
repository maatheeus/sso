<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Screen extends Model
{
    protected $table = 'acl_telas';

    protected $fillable = ['modulo_id', 'slug', 'nome', 'ordem'];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'modulo_id');
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(Permission::class, 'tela_id');
    }
}
