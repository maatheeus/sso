<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Clients;

use App\Actions\Clients\UpdateClientCnpjAction;
use App\Models\Client;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class UpdateClientCnpjActionTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private UpdateClientCnpjAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();

        $this->action = app(UpdateClientCnpjAction::class);
    }

    public function test_handle_updates_cnpj_of_client(): void
    {
        $client = $this->createClient();

        $this->action->handle($client, '22.222.222/0001-22');

        $this->assertSame('22.222.222/0001-22', Client::query()->find($client->id)->cnpj);
    }

    public function test_handle_does_not_change_cnpj_of_other_clients_sharing_the_same_company(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $client  = $this->createClient(['empresas_clientes_id' => $company->id, 'cnpj' => '11.111.111/0001-11']);
        $sibling = $this->createClient(['empresas_clientes_id' => $company->id, 'cnpj' => '11.111.111/0001-11']);

        $this->action->handle($client, '22.222.222/0001-22');

        $this->assertSame('22.222.222/0001-22', $client->refresh()->cnpj);
        $this->assertSame('11.111.111/0001-11', $sibling->refresh()->cnpj);
    }

    private function createClient(array $overrides = []): Client
    {
        $client = new Client();
        $client->fill(array_merge([
            'descricao'  => 'Cliente Teste',
            'nome_banco' => 'db_teste',
            'usuario'    => 'usuario',
            'status'     => 1,
            'created'    => now(),
        ], $overrides));
        $client->senha = 'senha';
        $client->save();

        return $client->refresh();
    }
}
