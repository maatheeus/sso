<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\CompanyClients;

use App\Actions\CompanyClients\ToggleCompanyClientStatusAction;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class ToggleCompanyClientStatusActionTest extends TestCase
{
    use CreatesDomainTables;

    private ToggleCompanyClientStatusAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(ToggleCompanyClientStatusAction::class);
    }

    public function test_handle_deactivates_active_company(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);

        $result = $this->action->handle($company);

        $this->assertSame(0, (int) $result->status);
        $this->assertSame(0, (int) CompanyClient::query()->findOrFail($company->id)->status);
    }

    public function test_handle_activates_inactive_company(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 0]);

        $result = $this->action->handle($company);

        $this->assertSame(1, (int) $result->status);
        $this->assertSame(1, (int) CompanyClient::query()->findOrFail($company->id)->status);
    }
}
