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

    public function test_pagina_sem_filtros_ordena_por_created_desc(): void
    {
        $antigo  = $this->makeClient(['created' => '2026-01-01 00:00:00']);
        $recente = $this->makeClient(['created' => '2026-03-01 00:00:00']);

        $result = $this->repository->paginateWithFilters();

        $this->assertSame(2, $result->total());
        $this->assertSame(10, $result->perPage());
        $this->assertSame(
            [$recente->id, $antigo->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_filtra_por_nome_na_descricao(): void
    {
        $alvo = $this->makeClient(['descricao' => 'Prefeitura Municipal']);
        $this->makeClient(['descricao' => 'Escola Estadual']);

        $result = $this->repository->paginateWithFilters(['name' => 'Prefeitura']);

        $this->assertSame(1, $result->total());
        $this->assertSame($alvo->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_nome_no_nome_banco(): void
    {
        $alvo = $this->makeClient(['descricao' => 'Sem Match', 'nome_banco' => 'db_prefeitura']);
        $this->makeClient(['descricao' => 'Outro', 'nome_banco' => 'db_escola']);

        $result = $this->repository->paginateWithFilters(['name' => 'prefeitura']);

        $this->assertSame(1, $result->total());
        $this->assertSame($alvo->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_status_ativo(): void
    {
        $ativo = $this->makeClient(['status' => 1]);
        $this->makeClient(['status' => 0]);
        $this->makeClient(['status' => null]);

        $result = $this->repository->paginateWithFilters(['status' => 'ativo']);

        $this->assertSame(1, $result->total());
        $this->assertSame($ativo->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_status_inativo_inclui_status_nulo(): void
    {
        $this->makeClient(['status' => 1]);
        $inativo = $this->makeClient(['status' => 0, 'created' => '2026-02-01 00:00:00']);
        $nulo    = $this->makeClient(['status' => null, 'created' => '2026-01-01 00:00:00']);

        $result = $this->repository->paginateWithFilters(['status' => 'inativo']);

        $this->assertSame(2, $result->total());
        $this->assertSame(
            [$inativo->id, $nulo->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_ordena_por_nome_asc_e_desc(): void
    {
        $bravo = $this->makeClient(['descricao' => 'Bravo', 'created' => '2026-01-01 00:00:00']);
        $alfa  = $this->makeClient(['descricao' => 'Alfa', 'created' => '2026-02-01 00:00:00']);

        $asc = $this->repository->paginateWithFilters(['orderBy' => 'nome', 'order' => 'asc']);
        $this->assertSame([$alfa->id, $bravo->id], $asc->getCollection()->pluck('id')->all());

        $desc = $this->repository->paginateWithFilters(['orderBy' => 'nome', 'order' => 'desc']);
        $this->assertSame([$bravo->id, $alfa->id], $desc->getCollection()->pluck('id')->all());
    }

    public function test_paginacao_respeita_per_page(): void
    {
        collect(range(1, 3))->each(fn () => $this->makeClient());

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(3, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertCount(2, $result->getCollection());
    }

    public function test_itens_carregam_relacoes_de_empresa_e_produto(): void
    {
        DB::table('empresas_clientes')->insert(['id' => 7, 'nome' => 'Empresa', 'nome_fantasia' => 'Empresa Fantasia']);
        DB::table('produtos')->insert(['id' => 9, 'nome' => 'Produto X']);

        $this->makeClient(['empresas_clientes_id' => 7, 'produtos_id' => 9]);

        $item = $this->repository->paginateWithFilters()->getCollection()->first();

        $this->assertTrue($item->relationLoaded('companyClient'));
        $this->assertTrue($item->relationLoaded('product'));
        $this->assertSame('Empresa Fantasia', $item->companyClient->nome_fantasia);
        $this->assertSame('Produto X', $item->product->nome);
    }

    public function test_segunda_chamada_com_mesmos_filtros_usa_cache(): void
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

    public function test_criar_cliente_invalida_o_cache_via_versao(): void
    {
        $this->makeClient();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versaoAntes = cache()->get('clients_cache_version');
        $this->makeClient();
        $versaoDepois = cache()->get('clients_cache_version');

        $this->assertGreaterThan($versaoAntes, $versaoDepois);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_client_preenche_todos_os_campos_incluindo_conexao(): void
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

    public function test_create_client_sem_password_grava_senha_vazia(): void
    {
        $client = $this->repository->createClient($this->makeDto(['password' => null]));

        $this->assertSame('', $client->fresh()->senha);
    }

    public function test_update_client_nao_altera_dados_de_conexao_nem_created(): void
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
}
