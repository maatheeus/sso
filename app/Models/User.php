<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'senha'])]
#[Hidden(['senha', 'remember_token'])]
class User extends Authenticatable
{
    use HasFactory, Notifiable;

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

    public function group()
    {
        return $this->belongsTo(GroupInforgeneses::class, 'grupo_id');
    }
}
