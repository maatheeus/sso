<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'senha'])]
#[Hidden(['senha', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory;
    use Notifiable;

    private const CACHE_VERSION_KEY = 'users_cache_version';

    protected $table = 'usuarios';

    public $timestamps = false;

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected $fillable = [
        'nome',
        'login',
        'email',
        'celular',
        'acessarSistemas',
        'status',
        'grupo_id',
        'created',
    ];

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    protected static function booted(): void
    {
        static::created(fn () => self::refreshCacheVersion());
        static::updated(fn () => self::refreshCacheVersion());
        static::deleted(fn () => self::refreshCacheVersion());
    }

    public function getAuthPassword(): string
    {
        return $this->senha;
    }

    public function fill(array $attributes): static
    {
        unset($attributes['password']);

        return parent::fill($attributes);
    }

    public function save(array $options = []): bool
    {
        if (array_key_exists('password', $this->getDirty())) {
            throw new \RuntimeException('Attempt to update forbidden password field');
        }

        return parent::save($options);
    }

    public function setRememberToken($value): void
    {
        // No-op: do not update remember token
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'grupo_id');
    }

    public function hasPermission(string $permission): bool
    {
        return in_array($permission, $this->group?->permissionSlugs() ?? [], true);
    }

    private static function refreshCacheVersion(): void
    {
        cache()->forever(self::CACHE_VERSION_KEY, (int) cache()->get(self::CACHE_VERSION_KEY, 1) + 1);
    }
}
