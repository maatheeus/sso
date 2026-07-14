<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\ClientSystems;

use App\Actions\ClientSystems\ToggleClientSystemStatusAction;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class ToggleClientSystemStatusActionTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private ToggleClientSystemStatusAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();

        $this->action = app(ToggleClientSystemStatusAction::class);
    }

    public function test_handle_deactivates_active_system(): void
    {
        $system = $this->createSystem(['status' => 1]);

        $result = $this->action->handle($system);

        $this->assertSame(0, (int) $result->status);
        $this->assertSame(0, (int) ClientSystem::query()->findOrFail($system->id)->status);
    }

    public function test_handle_activates_inactive_system(): void
    {
        $system = $this->createSystem(['status' => 0]);

        $result = $this->action->handle($system, '2026-08-01');

        $this->assertSame(1, (int) $result->status);
        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($system->id)->status);
    }

    public function test_handle_sets_activation_deadline_when_activating(): void
    {
        $system = $this->createSystem(['status' => 0, 'prazo_ativacao' => null]);

        $this->action->handle($system, '2026-08-01');

        $this->assertSame('2026-08-01', ClientSystem::query()->findOrFail($system->id)->prazo_ativacao);
    }

    public function test_handle_does_not_change_activation_deadline_when_deactivating(): void
    {
        $system = $this->createSystem(['status' => 1, 'prazo_ativacao' => '2026-01-01']);

        $this->action->handle($system);

        $this->assertSame('2026-01-01', ClientSystem::query()->findOrFail($system->id)->prazo_ativacao);
    }

    private function createSystem(array $overrides = []): ClientSystem
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);

        $system = new ClientSystem();
        $system->fill(array_merge([
            'empresas_clientes_id' => $company->id,
            'descricao'            => 'Sistema Teste',
            'nome_banco'           => 'db_teste',
            'usuario'              => 'usuario',
            'created'              => now(),
        ], $overrides));
        $system->senha = 'senha';
        $system->save();

        return $system->refresh();
    }
}
