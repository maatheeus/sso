<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\ClientStoreRequest;
use App\Http\Requests\ClientUpdateRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class ClientUpdateRequestTest extends TestCase
{
    use CreatesDomainTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();
    }

    public function test_extends_the_store_request(): void
    {
        $this->assertInstanceOf(ClientStoreRequest::class, new ClientUpdateRequest());
    }

    public function test_does_not_expose_connection_fields(): void
    {
        $rules = (new ClientUpdateRequest())->rules();

        $this->assertArrayNotHasKey('database_name', $rules);
        $this->assertArrayNotHasKey('host', $rules);
        $this->assertArrayNotHasKey('driver', $rules);
        $this->assertArrayNotHasKey('username', $rules);
        $this->assertArrayNotHasKey('password', $rules);
        $this->assertArrayNotHasKey('master_user', $rules);
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new ClientUpdateRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new ClientUpdateRequest())->authorize());
    }

    public function test_complete_valid_data_passes(): void
    {
        DB::table('empresas_clientes')->insert(['id' => 1, 'nome' => 'Empresa X', 'status' => 1]);
        DB::table('produtos')->insert(['id' => 2, 'nome' => 'Produto Y', 'status' => 1]);

        $validator = $this->makeValidator([
            'company_client_id'   => 1,
            'product_id'          => 2,
            'company_code'        => 'EMP01',
            'description'         => 'Cliente de teste',
            'status'              => '1',
            'internal'            => '0',
            'client_url'          => 'https://cliente.example.com',
            'activation_deadline' => '2026-08-01',
            'block_date'          => '2026-12-01',
            'activation_note'     => 'Observação qualquer',
        ]);

        $this->assertFalse($validator->fails());
    }

    public function test_only_required_fields_pass(): void
    {
        $validator = $this->makeValidator([
            'status'   => '0',
            'internal' => '1',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function requiredFields(): array
    {
        return [
            'status'   => ['status'],
            'internal' => ['internal'],
        ];
    }

    #[DataProvider('requiredFields')]
    public function test_missing_required_field_fails(string $field): void
    {
        $data = ['status' => '1', 'internal' => '0'];
        unset($data[$field]);

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public static function invalidValues(): array
    {
        return [
            'company_client_id not integer' => ['company_client_id', 'abc'],
            'company_client_id nonexistent' => ['company_client_id', 999],
            'product_id not integer'        => ['product_id', 'abc'],
            'product_id nonexistent'        => ['product_id', 999],
            'company_code over 10'          => ['company_code', str_repeat('a', 11)],
            'description over 50'           => ['description', str_repeat('a', 51)],
            'cnpj over 50'                  => ['cnpj', str_repeat('a', 51)],
            'status not boolean'            => ['status', 'ativo'],
            'internal not boolean'          => ['internal', 'sim'],
            'client_url over 255'           => ['client_url', str_repeat('a', 256)],
            'activation_deadline invalid'   => ['activation_deadline', 'nao-e-data'],
            'block_date invalid'            => ['block_date', 'nao-e-data'],
            'activation_note not string'    => ['activation_note', ['x']],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_value_fails(string $field, mixed $value): void
    {
        $data         = ['status' => '1', 'internal' => '0'];
        $data[$field] = $value;

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_inherits_custom_attributes_from_store(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Status', $validator->errors()->first('status'));
        $this->assertStringContainsString('Interno', $validator->errors()->first('internal'));
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new ClientUpdateRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
