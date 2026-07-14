<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\CompanyClientUpdateRequest;
use App\Models\CompanyClient;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class CompanyClientUpdateRequestTest extends TestCase
{
    use CreatesDomainTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new CompanyClientUpdateRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new CompanyClientUpdateRequest())->authorize());
    }

    public function test_without_route_cnpj_of_existing_company_fails(): void
    {
        $this->createCompany(50, '11.111.111/0001-11');

        $data         = self::validData();
        $data['cnpj'] = '11.111.111/0001-11';

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('cnpj', $validator->errors()->toArray());
    }

    public function test_with_route_ignores_the_edited_companys_own_cnpj(): void
    {
        $company = $this->createCompany(50, '11.111.111/0001-11');

        $data         = self::validData();
        $data['cnpj'] = '11.111.111/0001-11';

        $request = $this->makeRequestWithRoute($company);

        $validator = Validator::make($data, $request->rules(), [], $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_with_route_cnpj_of_another_company_fails(): void
    {
        $edited = $this->createCompany(50, '11.111.111/0001-11');
        $this->createCompany(60, '22.222.222/0001-22');

        $data         = self::validData();
        $data['cnpj'] = '22.222.222/0001-22';

        $request = $this->makeRequestWithRoute($edited);

        $validator = Validator::make($data, $request->rules(), [], $request->attributes());

        $this->assertTrue($validator->fails());
    }

    public function test_attributes_maps_all_fields(): void
    {
        $this->assertSame([
            'nome_fantasia' => 'Nome Fantasia',
            'cnpj'          => 'CNPJ',
            'status'        => 'Status',
        ], (new CompanyClientUpdateRequest())->attributes());
    }

    private static function validData(): array
    {
        return [
            'nome_fantasia' => 'Empresa Exemplo',
            'status'        => '1',
        ];
    }

    private function createCompany(int $id, string $cnpj): CompanyClient
    {
        DB::table('empresas_clientes')->insert([
            'id'            => $id,
            'nome_fantasia' => 'Empresa ' . $id,
            'cnpj'          => $cnpj,
            'status'        => 1,
        ]);

        return CompanyClient::find($id);
    }

    private function makeRequestWithRoute(CompanyClient $company): CompanyClientUpdateRequest
    {
        $request = CompanyClientUpdateRequest::create('/clients/' . $company->id, 'PUT');

        $route = new Route('PUT', '/clients/{client}', []);
        $route->bind($request);
        $route->setParameter('client', $company);

        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new CompanyClientUpdateRequest();

        return Validator::make($data, $request->rules(), [], $request->attributes());
    }
}
