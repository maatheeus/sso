<?php

namespace App\Services;

class PasswordService
{
    public function generate(string $name, string $password): string
    {
        return md5($name . config('auth.providers.users.salt') . $password);
    }
}
