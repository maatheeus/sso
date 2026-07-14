<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\CompanyClientStoreRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class CompanyClientStoreRequestTest extends TestCase
{
    use CreatesDomainTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new CompanyClientStoreRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new CompanyClientStoreRequest())->authorize());
    }

    public function test_complete_valid_data_passes(): void
    {
        $this->assertFalse($this->makeValidator(self::validData())->fails());
    }

    public function test_only_required_fields_pass(): void
    {
        $validator = $this->makeValidator([
            'nome_fantasia' => 'Empresa X',
            'status'        => '1',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function requiredFields(): array
    {
        return [
            'nome_fantasia' => ['nome_fantasia'],
            'status'        => ['status'],
        ];
    }

    #[DataProvider('requiredFields')]
    public function test_missing_required_field_fails(string $field): void
    {
        $data = self::validData();
        unset($data[$field]);

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_cnpj_must_be_unique(): void
    {
        DB::table('empresas_clientes')->insert(['nome_fantasia' => 'Existente', 'cnpj' => '11.111.111/0001-11', 'status' => 1]);

        $validator = $this->makeValidator(self::validData(['cnpj' => '11.111.111/0001-11']));

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('cnpj', $validator->errors()->toArray());
    }

    public static function invalidValues(): array
    {
        return [
            'nome_fantasia over 255' => ['nome_fantasia', str_repeat('a', 256)],
            'cnpj over 50'           => ['cnpj', str_repeat('a', 51)],
            'status not boolean'     => ['status', 'ativo'],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_value_fails(string $field, mixed $value): void
    {
        $data         = self::validData();
        $data[$field] = $value;

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_attributes_maps_all_fields(): void
    {
        $this->assertSame([
            'nome_fantasia' => 'Nome Fantasia',
            'cnpj'          => 'CNPJ',
            'status'        => 'Status',
        ], (new CompanyClientStoreRequest())->attributes());
    }

    private static function validData(array $overrides = []): array
    {
        return array_merge([
            'nome_fantasia' => 'Empresa Exemplo',
            'cnpj'          => '11.111.111/0001-11',
            'status'        => '1',
        ], $overrides);
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new CompanyClientStoreRequest();

        return Validator::make($data, $request->rules(), [], $request->attributes());
    }
}
