<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\ClientSystemBulkToggleStatusRequest;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class ClientSystemBulkToggleStatusRequestTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new ClientSystemBulkToggleStatusRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new ClientSystemBulkToggleStatusRequest())->authorize());
    }

    public function test_system_ids_is_required(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $request = $this->makeRequestForCompany($company, []);

        $validator = Validator::make([], $request->rules(), [], $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('system_ids', $validator->errors()->toArray());
    }

    public function test_system_ids_must_belong_to_the_company(): void
    {
        $companyA    = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa A', 'status' => 1]);
        $companyB    = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa B', 'status' => 1]);
        $ownSystem   = $this->createSystem($companyA, ['status' => 1]);
        $otherSystem = $this->createSystem($companyB, ['status' => 1]);

        $data    = ['system_ids' => [$ownSystem->id, $otherSystem->id]];
        $request = $this->makeRequestForCompany($companyA, $data);

        $validator = Validator::make($data, $request->rules(), [], $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('system_ids.1', $validator->errors()->toArray());
    }

    public function test_deactivating_only_active_systems_does_not_require_deadline(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $system  = $this->createSystem($company, ['status' => 1]);

        $data    = ['system_ids' => [$system->id]];
        $request = $this->makeRequestForCompany($company, $data);

        $validator = Validator::make($data, $request->rules(), [], $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_activating_an_inactive_system_requires_deadline(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $system  = $this->createSystem($company, ['status' => 0]);

        $data    = ['system_ids' => [$system->id]];
        $request = $this->makeRequestForCompany($company, $data);

        $validator = Validator::make($data, $request->rules(), [], $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('activation_deadline', $validator->errors()->toArray());
    }

    public function test_activating_an_inactive_system_rejects_past_deadline(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $system  = $this->createSystem($company, ['status' => 0]);

        $data    = ['system_ids' => [$system->id], 'activation_deadline' => '2020-01-01'];
        $request = $this->makeRequestForCompany($company, $data);

        $validator = Validator::make($data, $request->rules(), [], $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('activation_deadline', $validator->errors()->toArray());
    }

    public function test_activating_an_inactive_system_with_valid_deadline_passes(): void
    {
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa', 'status' => 1]);
        $system  = $this->createSystem($company, ['status' => 0]);

        $data    = ['system_ids' => [$system->id], 'activation_deadline' => now()->addDay()->toDateString()];
        $request = $this->makeRequestForCompany($company, $data);

        $validator = Validator::make($data, $request->rules(), [], $request->attributes());

        $this->assertFalse($validator->fails());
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
            'status'               => 1,
            'created'              => now(),
        ], $overrides));
        $system->senha = 'senha';
        $system->save();

        return $system->refresh();
    }

    private function makeRequestForCompany(CompanyClient $company, array $data): ClientSystemBulkToggleStatusRequest
    {
        $request = ClientSystemBulkToggleStatusRequest::create('/clients/' . $company->id . '/systems/bulk-status', 'POST', $data);

        $route = new Route('POST', '/clients/{client}/systems/bulk-status', []);
        $route->bind($request);
        $route->setParameter('client', $company);

        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
