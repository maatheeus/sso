<?php

declare(strict_types = 1);

namespace App\Services;

class LegacyPasswordService
{
    private string $salt;

    public function __construct(string $salt)
    {
        $this->salt = $salt;
    }

    public function generate(string $password, ?string $login = null): string
    {
        return md5(($login ?? '') . $this->salt . $password);
    }
}
