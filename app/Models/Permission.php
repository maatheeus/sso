<?php

declare(strict_types = 1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Permission extends Model
{
    protected $table = 'acl_permissoes';

    protected $fillable = ['tela_id', 'acao', 'slug', 'nome'];

    protected static function booted(): void
    {
        // slug é derivado, nunca digitado: tela "users" + acao "view" => "users.view"
        static::creating(function (Permission $permission): void {
            $permission->slug ??= "{$permission->screen->slug}.{$permission->acao}";
        });

        static::saved(fn () => UserGroup::flushAllPermissionCaches());
        static::deleted(fn () => UserGroup::flushAllPermissionCaches());
    }

    public function screen(): BelongsTo
    {
        return $this->belongsTo(Screen::class, 'tela_id');
    }
}
