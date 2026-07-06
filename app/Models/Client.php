<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Client extends Model
{
    private const CACHE_VERSION_KEY = 'clients_cache_version';

    protected $table = 'banco';

    protected $primaryKey = 'id';

    public $timestamps = false;

    protected $fillable = [
        'empresas_clientes_id',
        'produtos_id',
        'codigo_empresa',
        'cnpj',
        'descricao',
        'nome_banco',
        'host',
        'driver_db',
        'usuario',
        'senha',
        'usuario_master',
        'status',
        'interno',
        'url_cliente',
        'prazo_ativacao',
        'data_bloquear',
        'observacao_ativacao',
        'created',
    ];

    protected $hidden = ['senha'];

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

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'produtos_id');
    }

    private static function refreshCacheVersion(): void
    {
        cache()->forever(self::CACHE_VERSION_KEY, (int) cache()->get(self::CACHE_VERSION_KEY, 1) + 1);
    }
}
