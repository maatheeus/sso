<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Clients;

use App\Actions\Clients\CreateClientAction;
use App\Models\Client;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class CreateClientActionTest extends TestCase
{
    use CreatesLegacyTables;

    private CreateClientAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        $this->action = app(CreateClientAction::class);
    }

    public function test_handle_cria_cliente_com_todos_os_campos(): void
    {
        $client = $this->action->handle([
            'company_client_id'   => '3',
            'product_id'          => '5',
            'company_code'        => 'EMP01',
            'description'         => 'Cliente de Teste',
            'database_name'       => 'db_cliente',
            'host'                => 'db.example.com',
            'driver'              => 'mysql',
            'username'            => 'usuario_db',
            'password'            => 'senha-db',
            'master_user'         => 'master',
            'status'              => '1',
            'internal'            => '1',
            'client_url'          => 'https://cliente.example.com',
            'activation_deadline' => '2026-12-31',
            'block_date'          => '2027-01-31',
            'activation_note'     => 'Observação de ativação',
        ]);

        $this->assertInstanceOf(Client::class, $client);
        $this->assertTrue($client->exists);

        $fresh = Client::query()->findOrFail($client->id);

        $this->assertSame(3, (int) $fresh->empresas_clientes_id);
        $this->assertSame(5, (int) $fresh->produtos_id);
        $this->assertSame('EMP01', $fresh->codigo_empresa);
        $this->assertSame('Cliente de Teste', $fresh->descricao);
        $this->assertSame('db_cliente', $fresh->nome_banco);
        $this->assertSame('db.example.com', $fresh->host);
        $this->assertSame('mysql', $fresh->driver_db);
        $this->assertSame('usuario_db', $fresh->usuario);
        $this->assertSame('senha-db', $fresh->senha);
        $this->assertSame('master', $fresh->usuario_master);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(1, (int) $fresh->interno);
        $this->assertSame('https://cliente.example.com', $fresh->url_cliente);
        $this->assertSame('2026-12-31', $fresh->prazo_ativacao);
        $this->assertSame('2027-01-31', $fresh->data_bloquear);
        $this->assertSame('Observação de ativação', $fresh->observacao_ativacao);
        $this->assertNotNull($fresh->created);
    }

    public function test_handle_aplica_padroes_para_campos_opcionais(): void
    {
        $client = $this->action->handle([
            'database_name' => 'db_minimo',
            'username'      => 'usuario_db',
            'status'        => '0',
        ]);

        $fresh = Client::query()->findOrFail($client->id);

        $this->assertNull($fresh->empresas_clientes_id);
        $this->assertNull($fresh->produtos_id);
        $this->assertNull($fresh->codigo_empresa);
        $this->assertNull($fresh->descricao);
        $this->assertSame('', $fresh->senha);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame(0, (int) $fresh->interno);
        $this->assertNull($fresh->url_cliente);
        $this->assertNull($fresh->prazo_ativacao);
        $this->assertNull($fresh->data_bloquear);
        $this->assertNull($fresh->observacao_ativacao);
    }
}
