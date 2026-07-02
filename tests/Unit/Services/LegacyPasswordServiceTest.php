<?php

declare(strict_types = 1);

namespace Tests\Unit\Services;

use App\Services\LegacyPasswordService;
use PHPUnit\Framework\TestCase;

class LegacyPasswordServiceTest extends TestCase
{
    public function test_generate_concatena_login_salt_e_senha(): void
    {
        $service = new LegacyPasswordService('meu-salt');

        $this->assertSame(md5('fulano' . 'meu-salt' . 'secret123'), $service->generate('secret123', 'fulano'));
    }

    public function test_login_null_vira_string_vazia(): void
    {
        $service = new LegacyPasswordService('meu-salt');

        $this->assertSame(md5('' . 'meu-salt' . 'secret123'), $service->generate('secret123', null));
    }

    public function test_login_omitido_equivale_a_login_null(): void
    {
        $service = new LegacyPasswordService('meu-salt');

        $this->assertSame($service->generate('secret123', null), $service->generate('secret123'));
    }

    public function test_tudo_vazio_gera_md5_de_string_vazia(): void
    {
        $service = new LegacyPasswordService('');

        $this->assertSame('d41d8cd98f00b204e9800998ecf8427e', $service->generate(''));
    }

    public function test_hash_tem_32_caracteres_hexadecimais(): void
    {
        $service = new LegacyPasswordService('salt');

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $service->generate('qualquer', 'login'));
    }

    public function test_salts_diferentes_geram_hashes_diferentes(): void
    {
        $serviceA = new LegacyPasswordService('salt-a');
        $serviceB = new LegacyPasswordService('salt-b');

        $this->assertNotSame($serviceA->generate('secret', 'fulano'), $serviceB->generate('secret', 'fulano'));
    }

    public function test_logins_diferentes_geram_hashes_diferentes(): void
    {
        $service = new LegacyPasswordService('salt');

        $this->assertNotSame($service->generate('secret', 'fulano'), $service->generate('secret', 'beltrano'));
    }

    public function test_geracao_e_deterministica(): void
    {
        $service = new LegacyPasswordService('salt');

        $this->assertSame($service->generate('secret', 'fulano'), $service->generate('secret', 'fulano'));
    }

    public function test_suporta_caracteres_multibyte(): void
    {
        $service = new LegacyPasswordService('sál');

        $this->assertSame(md5('joão' . 'sál' . 'çenha'), $service->generate('çenha', 'joão'));
    }
}
