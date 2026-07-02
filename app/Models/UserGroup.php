<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UserGroup extends Model
{
    private const CACHE_KEY = 'user_groups_all';

    private const PERMISSION_CACHE_PREFIX = 'group_permissions:';

    protected $table = 'grupo_usuarios';

    public $timestamps = false;

    protected $fillable = [
        'tipo',
        'nome',
        'descricao',
        'created',
        'status',
    ];

    protected static function booted(): void
    {
        static::created(fn () => cache()->forget(self::CACHE_KEY));
        static::updated(fn () => cache()->forget(self::CACHE_KEY));
        static::deleted(fn () => cache()->forget(self::CACHE_KEY));
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'grupo_id');
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'acl_grupo_permissao', 'grupo_id', 'permissao_id');
    }

    /**
     * Slugs de permissão do grupo, cacheados.
     *
     * @return list<string>
     */
    public function permissionSlugs(): array
    {
        return cache()->rememberForever(
            self::PERMISSION_CACHE_PREFIX . $this->id,
            fn (): array => $this->permissions()->pluck('slug')->all(),
        );
    }

    public static function flushPermissionCache(int $groupId): void
    {
        cache()->forget(self::PERMISSION_CACHE_PREFIX . $groupId);
    }

    public static function flushAllPermissionCaches(): void
    {
        self::pluck('id')->each(fn (int $id) => self::flushPermissionCache($id));
    }
}
