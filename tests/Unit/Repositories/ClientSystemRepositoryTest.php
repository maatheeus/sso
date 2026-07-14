<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Data\Dto\ClientSystemDTO;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use App\Repositories\ClientSystemRepository;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class ClientSystemRepositoryTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private ClientSystemRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();

        $this->repository = app(ClientSystemRepository::class);
    }

    private function makeCompany(): CompanyClient
    {
        return CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
    }

    private function makeSystem(CompanyClient $company, array $overrides = []): ClientSystem
    {
        static $sequence = 0;
        $sequence++;

        return ClientSystem::create(array_merge([
            'empresas_clientes_id' => $company->id,
            'descricao'            => 'Sistema ' . $sequence,
            'nome_banco'           => 'banco_' . $sequence,
            'host'                 => 'localhost',
            'usuario'              => 'root',
            'senha'                => 'segredo',
            'status'               => 1,
            'created'              => now(),
        ], $overrides));
    }

    private function makeDto(array $overrides = []): ClientSystemDTO
    {
        return ClientSystemDTO::fromArray(array_merge([
            'product_id'          => 2,
            'company_code'        => '0042',
            'description'         => 'Sistema Exemplo',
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

    public function test_create_system_fills_all_fields_including_connection(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');
        $company = $this->makeCompany();

        $system = $this->repository->createSystem($company, $this->makeDto());

        $fresh = ClientSystem::query()->find($system->id);

        $this->assertSame($company->id, (int) $fresh->empresas_clientes_id);
        $this->assertSame(2, (int) $fresh->produtos_id);
        $this->assertSame('0042', $fresh->codigo_empresa);
        $this->assertSame('Sistema Exemplo', $fresh->descricao);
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

    public function test_create_system_without_password_saves_empty_password(): void
    {
        $system = $this->repository->createSystem($this->makeCompany(), $this->makeDto(['password' => null]));

        $this->assertSame('', $system->fresh()->senha);
    }

    public function test_update_system_does_not_change_connection_data_or_created(): void
    {
        $system = $this->makeSystem($this->makeCompany(), [
            'nome_banco' => 'banco_original',
            'host'       => 'host_original',
            'driver_db'  => 'pgsql',
            'usuario'    => 'usuario_original',
            'senha'      => 'senha_original',
            'created'    => '2026-01-01 00:00:00',
        ]);

        Carbon::setTestNow('2026-06-15 12:00:00');

        $this->repository->updateSystem($system, $this->makeDto([
            'description'   => 'Descricao Nova',
            'database_name' => 'banco_novo',
            'host'          => 'host_novo',
            'driver'        => 'mysql',
            'username'      => 'usuario_novo',
            'password'      => 'senha_nova',
            'master_user'   => 'N',
            'status'        => '0',
        ]));

        $fresh = ClientSystem::query()->find($system->id);

        $this->assertSame('Descricao Nova', $fresh->descricao);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame('banco_original', $fresh->nome_banco);
        $this->assertSame('host_original', $fresh->host);
        $this->assertSame('pgsql', $fresh->driver_db);
        $this->assertSame('usuario_original', $fresh->usuario);
        $this->assertSame('senha_original', $fresh->senha);
        $this->assertSame('2026-01-01 00:00:00', $fresh->created);
    }

    public function test_toggle_status_deactivates_active_system(): void
    {
        $system = $this->makeSystem($this->makeCompany(), ['status' => 1]);

        $this->repository->toggleStatus($system);

        $this->assertSame(0, (int) ClientSystem::query()->findOrFail($system->id)->status);
    }

    public function test_toggle_status_activates_inactive_system(): void
    {
        $system = $this->makeSystem($this->makeCompany(), ['status' => 0]);

        $this->repository->toggleStatus($system, '2026-08-01');

        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($system->id)->status);
    }

    public function test_toggle_status_sets_activation_deadline_when_activating(): void
    {
        $system = $this->makeSystem($this->makeCompany(), ['status' => 0, 'prazo_ativacao' => null]);

        $this->repository->toggleStatus($system, '2026-08-01');

        $this->assertSame('2026-08-01', ClientSystem::query()->findOrFail($system->id)->prazo_ativacao);
    }

    public function test_toggle_status_does_not_change_activation_deadline_when_deactivating(): void
    {
        $system = $this->makeSystem($this->makeCompany(), ['status' => 1, 'prazo_ativacao' => '2026-01-01']);

        $this->repository->toggleStatus($system);

        $this->assertSame('2026-01-01', ClientSystem::query()->findOrFail($system->id)->prazo_ativacao);
    }

    public function test_toggle_many_status_deactivates_only_selected_active_systems_of_that_company(): void
    {
        $company = $this->makeCompany();
        $systemA = $this->makeSystem($company, ['status' => 1]);
        $systemB = $this->makeSystem($company, ['status' => 1]);
        $systemC = $this->makeSystem($company, ['status' => 1]);

        $affected = $this->repository->toggleManyStatus($company, [$systemA->id, $systemB->id]);

        $this->assertSame(2, $affected);
        $this->assertSame(0, (int) ClientSystem::query()->findOrFail($systemA->id)->status);
        $this->assertSame(0, (int) ClientSystem::query()->findOrFail($systemB->id)->status);
        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($systemC->id)->status);
    }

    public function test_toggle_many_status_activates_selected_inactive_systems_with_deadline(): void
    {
        $company = $this->makeCompany();
        $systemA = $this->makeSystem($company, ['status' => 0]);
        $systemB = $this->makeSystem($company, ['status' => 0]);

        $this->repository->toggleManyStatus($company, [$systemA->id, $systemB->id], '2026-08-01');

        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($systemA->id)->status);
        $this->assertSame('2026-08-01', ClientSystem::query()->findOrFail($systemA->id)->prazo_ativacao);
        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($systemB->id)->status);
    }

    public function test_toggle_many_status_does_not_affect_systems_from_other_companies(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $systemA  = $this->makeSystem($companyA, ['status' => 1]);
        $systemB  = $this->makeSystem($companyB, ['status' => 1]);

        $this->repository->toggleManyStatus($companyA, [$systemA->id, $systemB->id]);

        $this->assertSame(0, (int) ClientSystem::query()->findOrFail($systemA->id)->status);
        $this->assertSame(1, (int) ClientSystem::query()->findOrFail($systemB->id)->status);
    }
}
