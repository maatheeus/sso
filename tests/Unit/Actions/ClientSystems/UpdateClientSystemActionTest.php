<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\ClientSystems;

use App\Actions\ClientSystems\UpdateClientSystemAction;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class UpdateClientSystemActionTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private UpdateClientSystemAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();

        $this->action = app(UpdateClientSystemAction::class);
    }

    public function test_handle_updates_editable_fields(): void
    {
        $system = $this->createSystem();

        $result = $this->action->handle($system, [
            'product_id'          => '8',
            'company_code'        => 'EMP99',
            'description'         => 'Updated Description',
            'status'              => '0',
            'internal'            => '1',
            'client_url'          => 'https://new.example.com',
            'activation_deadline' => '2027-06-30',
            'block_date'          => '2027-07-31',
            'activation_note'     => 'New note',
        ]);

        $this->assertSame($system->id, $result->id);

        $fresh = ClientSystem::query()->findOrFail($system->id);

        $this->assertSame(8, (int) $fresh->produtos_id);
        $this->assertSame('EMP99', $fresh->codigo_empresa);
        $this->assertSame('Updated Description', $fresh->descricao);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame(1, (int) $fresh->interno);
        $this->assertSame('https://new.example.com', $fresh->url_cliente);
        $this->assertSame('2027-06-30', $fresh->prazo_ativacao);
        $this->assertSame('2027-07-31', $fresh->data_bloquear);
        $this->assertSame('New note', $fresh->observacao_ativacao);
    }

    public function test_handle_does_not_change_connection_data(): void
    {
        $system = $this->createSystem();

        $this->action->handle($system, [
            'description'   => 'Updated Description',
            'status'        => '1',
            'database_name' => 'db_attacker',
            'host'          => 'attacker.example.com',
            'driver'        => 'pgsql',
            'username'      => 'attacker_user',
            'password'      => 'attacker-password',
            'master_user'   => 'attacker_master',
        ]);

        $fresh = ClientSystem::query()->findOrFail($system->id);

        $this->assertSame('db_original', $fresh->nome_banco);
        $this->assertSame('db.example.com', $fresh->host);
        $this->assertSame('mysql', $fresh->driver_db);
        $this->assertSame('db_user', $fresh->usuario);
        $this->assertSame('original-password', $fresh->senha);
        $this->assertSame('master', $fresh->usuario_master);
    }

    public function test_handle_does_not_change_creation_date(): void
    {
        $system          = $this->createSystem();
        $createdOriginal = $system->created;

        $this->action->handle($system, [
            'description' => 'Updated Description',
            'status'      => '1',
        ]);

        $fresh = ClientSystem::query()->findOrFail($system->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    private function createSystem(): ClientSystem
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);

        $system                       = new ClientSystem();
        $system->empresas_clientes_id = $company->id;
        $system->produtos_id          = 5;
        $system->codigo_empresa       = 'EMP01';
        $system->descricao            = 'Original System';
        $system->nome_banco           = 'db_original';
        $system->host                 = 'db.example.com';
        $system->driver_db            = 'mysql';
        $system->usuario              = 'db_user';
        $system->senha                = 'original-password';
        $system->usuario_master       = 'master';
        $system->status               = 1;
        $system->interno              = 0;
        $system->created              = '2020-01-01 00:00:00';

        $system->save();

        return $system;
    }
}
