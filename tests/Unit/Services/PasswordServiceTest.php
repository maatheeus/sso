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

        config()->set('auth.providers.users.salt', 'salt-de-teste');

        $this->service = new PasswordService();
    }

    public function test_generate_concatena_nome_salt_e_senha(): void
    {
        $this->assertSame(md5('fulano' . 'salt-de-teste' . 'secret123'), $this->service->generate('fulano', 'secret123'));
    }

    public function test_hash_tem_32_caracteres_hexadecimais(): void
    {
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $this->service->generate('fulano', 'secret123'));
    }

    public function test_usa_o_salt_configurado_no_momento_da_geracao(): void
    {
        $antes = $this->service->generate('fulano', 'secret123');

        config()->set('auth.providers.users.salt', 'outro-salt');

        $depois = $this->service->generate('fulano', 'secret123');

        $this->assertNotSame($antes, $depois);
        $this->assertSame(md5('fulano' . 'outro-salt' . 'secret123'), $depois);
    }

    public function test_salt_vazio_gera_md5_de_nome_e_senha(): void
    {
        config()->set('auth.providers.users.salt', '');

        $this->assertSame(md5('fulano' . 'secret123'), $this->service->generate('fulano', 'secret123'));
    }

    public function test_nomes_diferentes_geram_hashes_diferentes(): void
    {
        $this->assertNotSame($this->service->generate('fulano', 'secret123'), $this->service->generate('beltrano', 'secret123'));
    }

    public function test_senhas_diferentes_geram_hashes_diferentes(): void
    {
        $this->assertNotSame($this->service->generate('fulano', 'secret123'), $this->service->generate('fulano', 'outra-senha'));
    }

    public function test_geracao_e_deterministica(): void
    {
        $this->assertSame($this->service->generate('fulano', 'secret123'), $this->service->generate('fulano', 'secret123'));
    }

    public function test_nome_e_senha_vazios_geram_md5_do_salt(): void
    {
        $this->assertSame(md5('salt-de-teste'), $this->service->generate('', ''));
    }
}
