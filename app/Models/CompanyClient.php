<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CompanyClient extends Model
{
    private const CACHE_VERSION_KEY = 'company_clients_cache_version';

    protected $table = 'empresas_clientes';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'nome_fantasia',
        'cnpj',
        'status',
    ];

    protected static function booted(): void
    {
        static::created(fn () => self::refreshCacheVersion());
        static::updated(fn () => self::refreshCacheVersion());
        static::deleted(fn () => self::refreshCacheVersion());
    }

    public function systems(): HasMany
    {
        return $this->hasMany(ClientSystem::class, 'empresas_clientes_id');
    }

    private static function refreshCacheVersion(): void
    {
        cache()->forever(self::CACHE_VERSION_KEY, (int) cache()->get(self::CACHE_VERSION_KEY, 1) + 1);
    }
}
