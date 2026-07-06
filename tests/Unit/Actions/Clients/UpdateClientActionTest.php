<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Clients;

use App\Actions\Clients\UpdateClientAction;
use App\Models\Client;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class UpdateClientActionTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private UpdateClientAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();

        $this->action = app(UpdateClientAction::class);
    }

    public function test_handle_updates_editable_fields(): void
    {
        $client = $this->createClient();

        $result = $this->action->handle($client, [
            'company_client_id'   => '7',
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

        $this->assertSame($client->id, $result->id);

        $fresh = Client::query()->findOrFail($client->id);

        $this->assertSame(7, (int) $fresh->empresas_clientes_id);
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
        $client = $this->createClient();

        $this->action->handle($client, [
            'description'   => 'Updated Description',
            'status'        => '1',
            'database_name' => 'db_attacker',
            'host'          => 'attacker.example.com',
            'driver'        => 'pgsql',
            'username'      => 'attacker_user',
            'password'      => 'attacker-password',
            'master_user'   => 'attacker_master',
        ]);

        $fresh = Client::query()->findOrFail($client->id);

        $this->assertSame('db_original', $fresh->nome_banco);
        $this->assertSame('db.example.com', $fresh->host);
        $this->assertSame('mysql', $fresh->driver_db);
        $this->assertSame('db_user', $fresh->usuario);
        $this->assertSame('original-password', $fresh->senha);
        $this->assertSame('master', $fresh->usuario_master);
    }

    public function test_handle_does_not_change_creation_date(): void
    {
        $client          = $this->createClient();
        $createdOriginal = $client->created;

        $this->action->handle($client, [
            'description' => 'Updated Description',
            'status'      => '1',
        ]);

        $fresh = Client::query()->findOrFail($client->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    public function test_handle_updates_cnpj_of_client(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $client  = $this->createClient();

        $this->action->handle($client, [
            'company_client_id' => (string) $company->id,
            'description'       => 'Updated Description',
            'status'            => '1',
            'cnpj'              => '22.222.222/0001-22',
        ]);

        $this->assertSame('22.222.222/0001-22', Client::query()->find($client->id)->cnpj);
    }

    private function createClient(): Client
    {
        $client                       = new Client();
        $client->empresas_clientes_id = 3;
        $client->produtos_id          = 5;
        $client->codigo_empresa       = 'EMP01';
        $client->descricao            = 'Original Client';
        $client->nome_banco           = 'db_original';
        $client->host                 = 'db.example.com';
        $client->driver_db            = 'mysql';
        $client->usuario              = 'db_user';
        $client->senha                = 'original-password';
        $client->usuario_master       = 'master';
        $client->status               = 1;
        $client->interno              = 0;
        $client->created              = '2020-01-01 00:00:00';

        $client->save();

        return $client;
    }
}
