<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Data\Dto\ClientDTO;
use App\Models\Client;
use App\Repositories\ClientRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class ClientRepositoryTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private ClientRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();

        $this->repository = app(ClientRepository::class);
    }

    private function makeClient(array $overrides = []): Client
    {
        static $sequence = 0;
        $sequence++;

        return Client::create(array_merge([
            'descricao'  => 'Cliente ' . $sequence,
            'nome_banco' => 'banco_' . $sequence,
            'host'       => 'localhost',
            'usuario'    => 'root',
            'senha'      => 'segredo',
            'status'     => 1,
            'created'    => sprintf('2026-01-%02d 00:00:00', min($sequence, 28)),
        ], $overrides));
    }

    private function makeDto(array $overrides = []): ClientDTO
    {
        return ClientDTO::fromArray(array_merge([
            'company_client_id'   => 1,
            'product_id'          => 2,
            'company_code'        => '0042',
            'description'         => 'Cliente Exemplo',
            'database_name'       => 'banco_exemplo',
            'host'                => 'db.example.com',
            'driver'              => 'mysql',
            'username'            => 'usuario_db',
            'password'            => 'senha_db',
            'master_user'         => 'S',
            'status'              => '1',
            'internal'            => '1',
            'client_url'          => 'https://cliente.example.com',
            'activation_deadline' => '2026-08-01',
            'block_date'          => '2026-09-01',
            'activation_note'     => 'Observacao de ativacao',
        ], $overrides));
    }

    public function test_paginate_without_filters_orders_by_created_desc(): void
    {
        $old    = $this->makeClient(['created' => '2026-01-01 00:00:00']);
        $recent = $this->makeClient(['created' => '2026-03-01 00:00:00']);

        $result = $this->repository->paginateWithFilters();

        $this->assertSame(2, $result->total());
        $this->assertSame(10, $result->perPage());
        $this->assertSame(
            [$recent->id, $old->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_filters_by_name_in_description(): void
    {
        $target = $this->makeClient(['descricao' => 'Prefeitura Municipal']);
        $this->makeClient(['descricao' => 'Escola Estadual']);

        $result = $this->repository->paginateWithFilters(['name' => 'Prefeitura']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_name_in_database_name(): void
    {
        $target = $this->makeClient(['descricao' => 'Sem Match', 'nome_banco' => 'db_prefeitura']);
        $this->makeClient(['descricao' => 'Outro', 'nome_banco' => 'db_escola']);

        $result = $this->repository->paginateWithFilters(['name' => 'prefeitura']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_name_in_cnpj(): void
    {
        $target = $this->makeClient(['descricao' => 'Sem Match', 'cnpj' => '11.111.111/0001-11']);
        $this->makeClient(['descricao' => 'Outro', 'cnpj' => '22.222.222/0001-22']);

        $result = $this->repository->paginateWithFilters(['name' => '11.111.111']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_active_status(): void
    {
        $active = $this->makeClient(['status' => 1]);
        $this->makeClient(['status' => 0]);
        $this->makeClient(['status' => null]);

        $result = $this->repository->paginateWithFilters(['status' => 'ativo']);

        $this->assertSame(1, $result->total());
        $this->assertSame($active->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_inactive_status_includes_null_status(): void
    {
        $this->makeClient(['status' => 1]);
        $inactive   = $this->makeClient(['status' => 0, 'created' => '2026-02-01 00:00:00']);
        $nullStatus = $this->makeClient(['status' => null, 'created' => '2026-01-01 00:00:00']);

        $result = $this->repository->paginateWithFilters(['status' => 'inativo']);

        $this->assertSame(2, $result->total());
        $this->assertSame(
            [$inactive->id, $nullStatus->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_orders_by_name_asc_and_desc(): void
    {
        $bravo = $this->makeClient(['descricao' => 'Bravo', 'created' => '2026-01-01 00:00:00']);
        $alfa  = $this->makeClient(['descricao' => 'Alfa', 'created' => '2026-02-01 00:00:00']);

        $asc = $this->repository->paginateWithFilters(['orderBy' => 'nome', 'order' => 'asc']);
        $this->assertSame([$alfa->id, $bravo->id], $asc->getCollection()->pluck('id')->all());

        $desc = $this->repository->paginateWithFilters(['orderBy' => 'nome', 'order' => 'desc']);
        $this->assertSame([$bravo->id, $alfa->id], $desc->getCollection()->pluck('id')->all());
    }

    public function test_pagination_respects_per_page(): void
    {
        collect(range(1, 3))->each(fn () => $this->makeClient());

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(3, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertCount(2, $result->getCollection());
    }

    public function test_items_load_company_and_product_relations(): void
    {
        DB::table('empresas_clientes')->insert(['id' => 7, 'nome' => 'Empresa', 'nome_fantasia' => 'Empresa Fantasia', 'cnpj' => '11.111.111/0001-11']);
        DB::table('produtos')->insert(['id' => 9, 'nome' => 'Produto X']);

        $this->makeClient(['empresas_clientes_id' => 7, 'produtos_id' => 9]);

        $item = $this->repository->paginateWithFilters()->getCollection()->first();

        $this->assertTrue($item->relationLoaded('companyClient'));
        $this->assertTrue($item->relationLoaded('product'));
        $this->assertSame('Empresa Fantasia', $item->companyClient->nome_fantasia);
        $this->assertSame('11.111.111/0001-11', $item->companyClient->cnpj);
        $this->assertSame('Produto X', $item->product->nome);
    }

    public function test_second_call_with_same_filters_uses_cache(): void
    {
        $this->makeClient();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        DB::table('banco')->insert([
            'descricao'  => 'Fantasma',
            'nome_banco' => 'db_fantasma',
            'usuario'    => 'root',
            'senha'      => 'x',
            'created'    => '2026-05-01 00:00:00',
        ]);

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());
    }

    public function test_creating_client_invalidates_cache_via_version(): void
    {
        $this->makeClient();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versionBefore = cache()->get('clients_cache_version');
        $this->makeClient();
        $versionAfter = cache()->get('clients_cache_version');

        $this->assertGreaterThan($versionBefore, $versionAfter);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_client_fills_all_fields_including_connection(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        $client = $this->repository->createClient($this->makeDto());

        $fresh = Client::query()->find($client->id);

        $this->assertSame(1, (int) $fresh->empresas_clientes_id);
        $this->assertSame(2, (int) $fresh->produtos_id);
        $this->assertSame('0042', $fresh->codigo_empresa);
        $this->assertSame('Cliente Exemplo', $fresh->descricao);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(1, (int) $fresh->interno);
        $this->assertSame('https://cliente.example.com', $fresh->url_cliente);
        $this->assertSame('2026-08-01', $fresh->prazo_ativacao);
        $this->assertSame('2026-09-01', $fresh->data_bloquear);
        $this->assertSame('Observacao de ativacao', $fresh->observacao_ativacao);
        $this->assertSame('banco_exemplo', $fresh->nome_banco);
        $this->assertSame('db.example.com', $fresh->host);
        $this->assertSame('mysql', $fresh->driver_db);
        $this->assertSame('usuario_db', $fresh->usuario);
        $this->assertSame('senha_db', $fresh->senha);
        $this->assertSame('S', $fresh->usuario_master);
        $this->assertSame('2026-06-15 12:00:00', $fresh->created);
    }

    public function test_create_client_without_password_saves_empty_password(): void
    {
        $client = $this->repository->createClient($this->makeDto(['password' => null]));

        $this->assertSame('', $client->fresh()->senha);
    }

    public function test_update_client_does_not_change_connection_data_or_created(): void
    {
        $client = $this->makeClient([
            'nome_banco' => 'banco_original',
            'host'       => 'host_original',
            'driver_db'  => 'pgsql',
            'usuario'    => 'usuario_original',
            'senha'      => 'senha_original',
            'created'    => '2026-01-01 00:00:00',
        ]);

        Carbon::setTestNow('2026-06-15 12:00:00');

        $this->repository->updateClient($client, $this->makeDto([
            'description'   => 'Descricao Nova',
            'database_name' => 'banco_novo',
            'host'          => 'host_novo',
            'driver'        => 'mysql',
            'username'      => 'usuario_novo',
            'password'      => 'senha_nova',
            'master_user'   => 'N',
            'status'        => '0',
        ]));

        $fresh = Client::query()->find($client->id);

        $this->assertSame('Descricao Nova', $fresh->descricao);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame('banco_original', $fresh->nome_banco);
        $this->assertSame('host_original', $fresh->host);
        $this->assertSame('pgsql', $fresh->driver_db);
        $this->assertSame('usuario_original', $fresh->usuario);
        $this->assertSame('senha_original', $fresh->senha);
        $this->assertSame('2026-01-01 00:00:00', $fresh->created);
    }

    public function test_toggle_status_deactivates_active_client(): void
    {
        $client = $this->makeClient(['status' => 1]);

        $this->repository->toggleStatus($client);

        $this->assertSame(0, (int) Client::query()->findOrFail($client->id)->status);
    }

    public function test_toggle_status_activates_inactive_client(): void
    {
        $client = $this->makeClient(['status' => 0]);

        $this->repository->toggleStatus($client);

        $this->assertSame(1, (int) Client::query()->findOrFail($client->id)->status);
    }

    public function test_update_cnpj_persists_new_value_for_client_only(): void
    {
        $client  = $this->makeClient(['cnpj' => '11.111.111/0001-11']);
        $sibling = $this->makeClient(['cnpj' => '11.111.111/0001-11']);

        $this->repository->updateCnpj($client, '22.222.222/0001-22');

        $this->assertSame('22.222.222/0001-22', Client::query()->findOrFail($client->id)->cnpj);
        $this->assertSame('11.111.111/0001-11', Client::query()->findOrFail($sibling->id)->cnpj);
    }
}
