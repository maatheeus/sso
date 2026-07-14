<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\CompanyClients;

use App\Actions\CompanyClients\UpdateCompanyClientAction;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class UpdateCompanyClientActionTest extends TestCase
{
    use CreatesDomainTables;

    private UpdateCompanyClientAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(UpdateCompanyClientAction::class);
    }

    public function test_handle_updates_editable_fields(): void
    {
        $company = CompanyClient::query()->forceCreate([
            'nome_fantasia' => 'Original Fantasia',
            'cnpj'          => '11.111.111/0001-11',
            'status'        => 1,
        ]);

        $result = $this->action->handle($company, [
            'nome_fantasia' => 'Atualizado Fantasia',
            'cnpj'          => '22.222.222/0001-22',
            'status'        => '0',
        ]);

        $this->assertSame($company->id, $result->id);

        $fresh = CompanyClient::query()->findOrFail($company->id);
        $this->assertSame('Atualizado Fantasia', $fresh->nome_fantasia);
        $this->assertSame('22.222.222/0001-22', $fresh->cnpj);
        $this->assertSame(0, (int) $fresh->status);
    }
}
