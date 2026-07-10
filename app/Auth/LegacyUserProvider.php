<?php

declare(strict_types = 1);

namespace App\Auth;

use App\Services\LegacyPasswordService;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;

class LegacyUserProvider extends EloquentUserProvider
{
    protected LegacyPasswordService $legacyPasswordService;

    protected string $salt;

    public function __construct(string $model, string $salt)
    {
        parent::__construct(app('hash'), $model);
        $this->salt                  = env('LEGACY_PASSWORD_SALT', $salt);
        $this->legacyPasswordService = new LegacyPasswordService($this->salt);
    }

    /**
     * Prevent Laravel from rehashing and updating the password field.
     */
    public function needsRehash(string $hashed): bool
    {
        return false;
    }

    /**
     * Prevent Laravel from updating the remember token.
     */
    public function updateRememberToken(AuthenticatableContract $user, #[\SensitiveParameter] $token): void
    {
        // No-op: do not update remember token for legacy users
    }

    public function validateCredentials(AuthenticatableContract $user, array $credentials): bool
    {
        $plain      = $credentials['password'] ?? '';
        $login      = $credentials['login'] ?? $user->login ?? $user->name ?? null;
        $legacyHash = $this->legacyPasswordService->generate($plain, $login);

        return $user->getAuthPassword() === $legacyHash;
    }

    public function retrieveByCredentials(array $credentials)
    {
        \Log::debug('Legacy Auth retrieveByCredentials', [
        'login' => $credentials['login'] ?? null,]);

        return parent::retrieveByCredentials($credentials);
    }
}
