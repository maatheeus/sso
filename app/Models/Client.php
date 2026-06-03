<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    private const CACHE_VERSION_KEY = 'clients_cache_version';

    protected $table = 'clientes';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'nome',
        'foto',
        'descricao',
        'created',
        'status',
    ];

    protected static function booted(): void
    {
        static::created(fn () => self::refreshCacheVersion());
        static::updated(fn () => self::refreshCacheVersion());
        static::deleted(fn () => self::refreshCacheVersion());
    }

    private static function refreshCacheVersion(): void
    {
        cache()->forever(self::CACHE_VERSION_KEY, (int) cache()->get(self::CACHE_VERSION_KEY, 1) + 1);
    }
}
