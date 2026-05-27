<?php

declare(strict_types=1);

namespace App\Models;

//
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
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $table = 'usuarios';
    public $timestamps = false;

    protected $primaryKey = 'id';
    public $incrementing = true;
    protected $keyType = 'int';

    public function getAuthIdentifierName(): string
    {
        return 'id';
    }

    public function getAuthPassword(): string
    {
        return $this->senha;
    }

    /**
     * Ignore 'password' key to prevent it from being set and marked dirty.
     */
    public function fill(array $attributes): static
    {
        unset($attributes['password']);
        return parent::fill($attributes);
    }

    /**
     * Prevent any update to the 'password' field.
     */
    public function save(array $options = []): bool
    {
        if (array_key_exists('password', $this->getDirty())) {
            throw new \RuntimeException('Attempt to update forbidden password field');
        }
        return parent::save($options);
    }

    /**
     * Prevent updating the remember token for legacy users.
     */
    public function setRememberToken($value): void
    {
        // No-op: do not update remember token
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
        ];
    }
}
