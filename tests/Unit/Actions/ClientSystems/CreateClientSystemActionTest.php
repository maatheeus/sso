<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\ClientSystems;

use App\Actions\ClientSystems\CreateClientSystemAction;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class CreateClientSystemActionTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private CreateClientSystemAction $action;

    private CompanyClient $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();

        $this->action  = app(CreateClientSystemAction::class);
        $this->company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
    }

    public function test_handle_creates_system_with_all_fields(): void
    {
        $system = $this->action->handle($this->company, [
            'product_id'          => '5',
            'company_code'        => 'EMP01',
            'description'         => 'Test System',
            'database_name'       => 'db_client',
            'host'                => 'db.example.com',
            'driver'              => 'mysql',
            'username'            => 'db_user',
            'password'            => 'db-password',
            'master_user'         => 'master',
            'status'              => '1',
            'internal'            => '1',
            'client_url'          => 'https://client.example.com',
            'activation_deadline' => '2026-12-31',
            'block_date'          => '2027-01-31',
            'activation_note'     => 'Activation note',
        ]);

        $this->assertInstanceOf(ClientSystem::class, $system);
        $this->assertTrue($system->exists);

        $fresh = ClientSystem::query()->findOrFail($system->id);

        $this->assertSame($this->company->id, (int) $fresh->empresas_clientes_id);
        $this->assertSame(5, (int) $fresh->produtos_id);
        $this->assertSame('EMP01', $fresh->codigo_empresa);
        $this->assertSame('Test System', $fresh->descricao);
        $this->assertSame('db_client', $fresh->nome_banco);
        $this->assertSame('db.example.com', $fresh->host);
        $this->assertSame('mysql', $fresh->driver_db);
        $this->assertSame('db_user', $fresh->usuario);
        $this->assertSame('db-password', $fresh->senha);
        $this->assertSame('master', $fresh->usuario_master);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(1, (int) $fresh->interno);
        $this->assertSame('https://client.example.com', $fresh->url_cliente);
        $this->assertSame('2026-12-31', $fresh->prazo_ativacao);
        $this->assertSame('2027-01-31', $fresh->data_bloquear);
        $this->assertSame('Activation note', $fresh->observacao_ativacao);
        $this->assertNotNull($fresh->created);
    }

    public function test_handle_applies_defaults_for_optional_fields(): void
    {
        $system = $this->action->handle($this->company, [
            'database_name' => 'db_minimal',
            'username'      => 'db_user',
            'status'        => '0',
        ]);

        $fresh = ClientSystem::query()->findOrFail($system->id);

        $this->assertSame($this->company->id, (int) $fresh->empresas_clientes_id);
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
