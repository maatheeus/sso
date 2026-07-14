<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\ClientSystems;

use App\Actions\ClientSystems\ToggleClientSystemsStatusAction;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class ToggleClientSystemsStatusActionTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private ToggleClientSystemsStatusAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();

        $this->action = app(ToggleClientSystemsStatusAction::class);
    }

    public function test_handle_deactivates_selected_active_systems(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $systemA = $this->createSystem($company, ['status' => 1]);
        $systemB = $this->createSystem($company, ['status' => 1]);
        $systemC = $this->createSystem($company, ['status' => 1]);

        $affected = $this->action->handle($company, [$systemA->id, $systemB->id]);

        $this->assertSame(2, $affected);
        $this->assertSame(0, (int) ClientSystem::query()->findOrFail($systemA->id)->status);
        $this->assertSame(0, (int) ClientSystem::query()->findOrFail($systemB->id)->status);
        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($systemC->id)->status);
    }

    public function test_handle_activates_selected_inactive_systems_with_deadline(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $systemA = $this->createSystem($company, ['status' => 0]);
        $systemB = $this->createSystem($company, ['status' => 0]);

        $this->action->handle($company, [$systemA->id, $systemB->id], '2026-08-01');

        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($systemA->id)->status);
        $this->assertSame('2026-08-01', ClientSystem::query()->findOrFail($systemA->id)->prazo_ativacao);
        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($systemB->id)->status);
    }

    public function test_handle_toggles_mixed_batch_of_active_and_inactive_systems(): void
    {
        $company  = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $active   = $this->createSystem($company, ['status' => 1]);
        $inactive = $this->createSystem($company, ['status' => 0]);

        $this->action->handle($company, [$active->id, $inactive->id], '2026-08-01');

        $this->assertSame(0, (int) ClientSystem::query()->findOrFail($active->id)->status);
        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($inactive->id)->status);
    }

    private function createSystem(CompanyClient $company, array $overrides = []): ClientSystem
    {
        static $sequence = 0;
        $sequence++;

        $system = new ClientSystem();
        $system->fill(array_merge([
            'empresas_clientes_id' => $company->id,
            'descricao'            => 'Sistema ' . $sequence,
            'nome_banco'           => 'db_teste_' . $sequence,
            'usuario'              => 'usuario',
            'created'              => now(),
        ], $overrides));
        $system->senha = 'senha';
        $system->save();

        return $system->refresh();
    }
}
