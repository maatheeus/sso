<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Faq extends Model
{
    private const CACHE_VERSION_KEY = 'faqs_cache_version';

    protected $table = 'faq';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'pergunta',
        'resposta',
        'tag',
        'created',
        'status',
        'usuario_id',
    ];

    protected static function booted(): void
    {
        static::created(fn () => self::refreshCacheVersion());
        static::updated(fn () => self::refreshCacheVersion());
        static::deleted(fn () => self::refreshCacheVersion());
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    private static function refreshCacheVersion(): void
    {
        cache()->forever(self::CACHE_VERSION_KEY, (int) cache()->get(self::CACHE_VERSION_KEY, 1) + 1);
    }
}
