<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\CompanyClients;

use App\Actions\CompanyClients\CreateCompanyClientAction;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class CreateCompanyClientActionTest extends TestCase
{
    use CreatesDomainTables;

    private CreateCompanyClientAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(CreateCompanyClientAction::class);
    }

    public function test_handle_creates_company_with_all_fields(): void
    {
        $company = $this->action->handle([
            'nome_fantasia' => 'Nome Fantasia',
            'cnpj'          => '11.111.111/0001-11',
            'status'        => '1',
        ]);

        $this->assertInstanceOf(CompanyClient::class, $company);
        $this->assertTrue($company->exists);

        $fresh = CompanyClient::query()->findOrFail($company->id);

        $this->assertSame('Nome Fantasia', $fresh->nome_fantasia);
        $this->assertSame('11.111.111/0001-11', $fresh->cnpj);
        $this->assertSame(1, (int) $fresh->status);
    }

    public function test_handle_applies_defaults_for_optional_fields(): void
    {
        $company = $this->action->handle([
            'nome_fantasia' => 'Somente Nome Fantasia',
            'status'        => '0',
        ]);

        $fresh = CompanyClient::query()->findOrFail($company->id);

        $this->assertSame('Somente Nome Fantasia', $fresh->nome_fantasia);
        $this->assertNull($fresh->cnpj);
        $this->assertSame(0, (int) $fresh->status);
    }
}
