<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Models\CompanyClient;
use App\Repositories\CompanyClientRepository;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class CompanyClientRepositoryTest extends TestCase
{
    use CreatesDomainTables;

    private CompanyClientRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->repository = app(CompanyClientRepository::class);
    }

    public function test_all_returns_only_active_companies_ordered_by_trade_name(): void
    {
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Zeta', 'status' => 1]);
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Alfa', 'status' => 1]);
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Inativa', 'status' => 0]);

        $result = $this->repository->all();

        $this->assertCount(2, $result);
        $this->assertSame(['Alfa', 'Zeta'], $result->pluck('nome_fantasia')->all());
    }

    public function test_all_returns_empty_collection_without_active_companies(): void
    {
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Inativa', 'status' => 0]);

        $this->assertCount(0, $this->repository->all());
    }

    public function test_second_call_uses_cache(): void
    {
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);

        $this->assertCount(1, $this->repository->all());

        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Fantasma', 'status' => 1]);

        $this->assertCount(1, $this->repository->all());
        $this->assertTrue(cache()->has('company_clients_all'));
    }
}
