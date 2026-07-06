<?php

declare(strict_types = 1);

namespace Tests\Unit\Services;

use App\Services\LegacyPasswordService;
use PHPUnit\Framework\TestCase;

class LegacyPasswordServiceTest extends TestCase
{
    public function test_generate_concatenates_login_salt_and_password(): void
    {
        $service = new LegacyPasswordService('my-salt');

        $this->assertSame(md5('johndoe' . 'my-salt' . 'secret123'), $service->generate('secret123', 'johndoe'));
    }

    public function test_null_login_becomes_empty_string(): void
    {
        $service = new LegacyPasswordService('my-salt');

        $this->assertSame(md5('' . 'my-salt' . 'secret123'), $service->generate('secret123', null));
    }

    public function test_omitted_login_is_equivalent_to_null_login(): void
    {
        $service = new LegacyPasswordService('my-salt');

        $this->assertSame($service->generate('secret123', null), $service->generate('secret123'));
    }

    public function test_everything_empty_generates_md5_of_empty_string(): void
    {
        $service = new LegacyPasswordService('');

        $this->assertSame('d41d8cd98f00b204e9800998ecf8427e', $service->generate(''));
    }

    public function test_hash_has_32_hexadecimal_characters(): void
    {
        $service = new LegacyPasswordService('salt');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $service->generate('anything', 'login'));
    }

    public function test_different_salts_generate_different_hashes(): void
    {
        $serviceA = new LegacyPasswordService('salt-a');
        $serviceB = new LegacyPasswordService('salt-b');

        $this->assertNotSame($serviceA->generate('secret', 'johndoe'), $serviceB->generate('secret', 'johndoe'));
    }

    public function test_different_logins_generate_different_hashes(): void
    {
        $service = new LegacyPasswordService('salt');

        $this->assertNotSame($service->generate('secret', 'johndoe'), $service->generate('secret', 'janedoe'));
    }

    public function test_generation_is_deterministic(): void
    {
        $service = new LegacyPasswordService('salt');

        $this->assertSame($service->generate('secret', 'johndoe'), $service->generate('secret', 'johndoe'));
    }

    public function test_supports_multibyte_characters(): void
    {
        $service = new LegacyPasswordService('sál');

        $this->assertSame(md5('joão' . 'sál' . 'çenha'), $service->generate('çenha', 'joão'));
    }
}
