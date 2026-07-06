<?php

declare(strict_types = 1);

namespace Tests\Unit\Services;

use App\Services\PasswordService;
use Tests\TestCase;

class PasswordServiceTest extends TestCase
{
    private PasswordService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('auth.providers.users.salt', 'test-salt');

        $this->service = new PasswordService();
    }

    public function test_generate_concatenates_name_salt_and_password(): void
    {
        $this->assertSame(md5('johndoe' . 'test-salt' . 'secret123'), $this->service->generate('johndoe', 'secret123'));
    }

    public function test_hash_has_32_hexadecimal_characters(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $this->service->generate('johndoe', 'secret123'));
    }

    public function test_uses_the_salt_configured_at_generation_time(): void
    {
        $before = $this->service->generate('johndoe', 'secret123');

        config()->set('auth.providers.users.salt', 'other-salt');

        $after = $this->service->generate('johndoe', 'secret123');

        $this->assertNotSame($before, $after);
        $this->assertSame(md5('johndoe' . 'other-salt' . 'secret123'), $after);
    }

    public function test_empty_salt_generates_md5_of_name_and_password(): void
    {
        config()->set('auth.providers.users.salt', '');

        $this->assertSame(md5('johndoe' . 'secret123'), $this->service->generate('johndoe', 'secret123'));
    }

    public function test_different_names_generate_different_hashes(): void
    {
        $this->assertNotSame($this->service->generate('johndoe', 'secret123'), $this->service->generate('janedoe', 'secret123'));
    }

    public function test_different_passwords_generate_different_hashes(): void
    {
        $this->assertNotSame($this->service->generate('johndoe', 'secret123'), $this->service->generate('johndoe', 'other-password'));
    }

    public function test_generation_is_deterministic(): void
    {
        $this->assertSame($this->service->generate('johndoe', 'secret123'), $this->service->generate('johndoe', 'secret123'));
    }

    public function test_empty_name_and_password_generate_md5_of_salt(): void
    {
        $this->assertSame(md5('test-salt'), $this->service->generate('', ''));
    }
}
