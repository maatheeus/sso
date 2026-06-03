<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Informative extends Model
{
    private const CACHE_VERSION_KEY = 'informatives_cache_version';

    protected $table = 'informativos';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'nivel',
        'titulo',
        'texto',
        'status',
        'created',
        'tipo_informativo_id',
        'tabelas_flex_id',
        'produtos_id',
        'empresas_clientes_id',
        'data_inicio',
        'data_fim',
        'periodicidade_dias',
    ];

    protected static function booted(): void
    {
        static::created(fn () => self::refreshCacheVersion());
        static::updated(fn () => self::refreshCacheVersion());
        static::deleted(fn () => self::refreshCacheVersion());
    }

    public function companyClient(): BelongsTo
    {
        return $this->belongsTo(CompanyClient::class, 'empresas_clientes_id');
    }

    public function flexTable(): BelongsTo
    {
        return $this->belongsTo(FlexTable::class, 'tabelas_flex_id');
    }

    public function informativeType(): BelongsTo
    {
        return $this->belongsTo(InformativeType::class, 'tipo_informativo_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'produtos_id');
    }

    private static function refreshCacheVersion(): void
    {
        cache()->forever(self::CACHE_VERSION_KEY, (int) cache()->get(self::CACHE_VERSION_KEY, 1) + 1);
    }
}
