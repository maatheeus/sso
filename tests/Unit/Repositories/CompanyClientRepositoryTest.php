<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Data\Dto\CompanyClientDTO;
use App\Models\CompanyClient;
use App\Repositories\CompanyClientRepository;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class CompanyClientRepositoryTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private CompanyClientRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();
        $this->createLegacyTables();

        $this->repository = app(CompanyClientRepository::class);
    }

    private function makeCompany(array $overrides = []): CompanyClient
    {
        static $sequence = 0;
        $sequence++;

        return CompanyClient::create(array_merge([
            'nome_fantasia' => 'Empresa ' . $sequence,
            'status'        => 1,
        ], $overrides));
    }

    private function makeDto(array $overrides = []): CompanyClientDTO
    {
        return CompanyClientDTO::fromArray(array_merge([
            'nome_fantasia' => 'Empresa Exemplo',
            'cnpj'          => '11.111.111/0001-11',
            'status'        => '1',
        ], $overrides));
    }

    public function test_filters_by_name_in_nome_fantasia(): void
    {
        $target = $this->makeCompany(['nome_fantasia' => 'Prefeitura Municipal']);
        $this->makeCompany(['nome_fantasia' => 'Escola Estadual']);

        $result = $this->repository->paginateWithFilters(['name' => 'Prefeitura']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_name_in_cnpj(): void
    {
        $target = $this->makeCompany(['nome_fantasia' => 'Sem Match', 'cnpj' => '11.111.111/0001-11']);
        $this->makeCompany(['nome_fantasia' => 'Outro', 'cnpj' => '22.222.222/0001-22']);

        $result = $this->repository->paginateWithFilters(['name' => '11.111.111']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_active_status(): void
    {
        $active = $this->makeCompany(['status' => 1]);
        $this->makeCompany(['status' => 0]);
        $this->makeCompany(['status' => null]);

        $result = $this->repository->paginateWithFilters(['status' => 'ativo']);

        $this->assertSame(1, $result->total());
        $this->assertSame($active->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_inactive_status_includes_null_status(): void
    {
        $this->makeCompany(['status' => 1]);
        $inactive   = $this->makeCompany(['status' => 0, 'nome_fantasia' => 'Bravo']);
        $nullStatus = $this->makeCompany(['status' => null, 'nome_fantasia' => 'Alfa']);

        $result = $this->repository->paginateWithFilters(['status' => 'inativo']);

        $this->assertSame(2, $result->total());
        $this->assertSame(
            [$nullStatus->id, $inactive->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_orders_by_name_asc_and_desc(): void
    {
        $bravo = $this->makeCompany(['nome_fantasia' => 'Bravo']);
        $alfa  = $this->makeCompany(['nome_fantasia' => 'Alfa']);

        $asc = $this->repository->paginateWithFilters(['order' => 'asc']);
        $this->assertSame([$alfa->id, $bravo->id], $asc->getCollection()->pluck('id')->all());

        $desc = $this->repository->paginateWithFilters(['order' => 'desc']);
        $this->assertSame([$bravo->id, $alfa->id], $desc->getCollection()->pluck('id')->all());
    }

    public function test_pagination_respects_per_page(): void
    {
        collect(range(1, 3))->each(fn () => $this->makeCompany());

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(3, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertCount(2, $result->getCollection());
    }

    public function test_second_call_with_same_filters_uses_cache(): void
    {
        $this->makeCompany();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        \Illuminate\Support\Facades\DB::table('empresas_clientes')->insert([
            'nome_fantasia' => 'Fantasma',
            'status'        => 1,
        ]);

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());
    }

    public function test_creating_company_invalidates_cache_via_version(): void
    {
        $this->makeCompany();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versionBefore = cache()->get('company_clients_cache_version');
        $this->makeCompany();
        $versionAfter = cache()->get('company_clients_cache_version');

        $this->assertGreaterThan($versionBefore, $versionAfter);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_company_fills_all_fields(): void
    {
        $company = $this->repository->createCompany($this->makeDto());

        $fresh = CompanyClient::query()->findOrFail($company->id);

        $this->assertSame('Empresa Exemplo', $fresh->nome_fantasia);
        $this->assertSame('11.111.111/0001-11', $fresh->cnpj);
        $this->assertSame(1, (int) $fresh->status);
    }

    public function test_update_company_changes_fields(): void
    {
        $company = $this->makeCompany(['nome_fantasia' => 'Original', 'cnpj' => '11.111.111/0001-11']);

        $this->repository->updateCompany($company, $this->makeDto([
            'nome_fantasia' => 'Atualizada',
            'cnpj'          => '22.222.222/0001-22',
            'status'        => '0',
        ]));

        $fresh = CompanyClient::query()->findOrFail($company->id);
        $this->assertSame('Atualizada', $fresh->nome_fantasia);
        $this->assertSame('22.222.222/0001-22', $fresh->cnpj);
        $this->assertSame(0, (int) $fresh->status);
    }

    public function test_toggle_status_deactivates_active_company(): void
    {
        $company = $this->makeCompany(['status' => 1]);

        $this->repository->toggleStatus($company);

        $this->assertSame(0, (int) CompanyClient::query()->findOrFail($company->id)->status);
    }

    public function test_toggle_status_activates_inactive_company(): void
    {
        $company = $this->makeCompany(['status' => 0]);

        $this->repository->toggleStatus($company);

        $this->assertSame(1, (int) CompanyClient::query()->findOrFail($company->id)->status);
    }
}
