<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\ClientStoreRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class ClientStoreRequestTest extends TestCase
{
    use CreatesDomainTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();
    }

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new ClientStoreRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new ClientStoreRequest())->authorize());
    }

    public function test_complete_valid_data_passes(): void
    {
        DB::table('empresas_clientes')->insert(['id' => 1, 'nome' => 'Empresa X', 'status' => 1]);
        DB::table('produtos')->insert(['id' => 2, 'nome' => 'Produto Y', 'status' => 1]);

        $this->assertFalse($this->makeValidator(self::validData())->fails());
    }

    public function test_only_required_fields_pass(): void
    {
        $validator = $this->makeValidator([
            'database_name' => 'banco_cliente',
            'username'      => 'sa',
            'password'      => 'secreta',
            'status'        => '1',
            'internal'      => '0',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function requiredFields(): array
    {
        return [
            'database_name' => ['database_name'],
            'username'      => ['username'],
            'password'      => ['password'],
            'status'        => ['status'],
            'internal'      => ['internal'],
        ];
    }

    #[DataProvider('requiredFields')]
    public function test_missing_required_field_fails(string $field): void
    {
        $data = self::validDataWithoutExists();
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
            'database_name over 100'        => ['database_name', str_repeat('a', 101)],
            'database_name not string'      => ['database_name', 123],
            'host over 50'                  => ['host', str_repeat('a', 51)],
            'driver outside list'           => ['driver', 'oracle'],
            'username over 100'             => ['username', str_repeat('a', 101)],
            'password over 100'             => ['password', str_repeat('a', 101)],
            'master_user over 10'           => ['master_user', str_repeat('a', 11)],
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
        $data         = self::validDataWithoutExists();
        $data[$field] = $value;

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public static function validDrivers(): array
    {
        return [
            'mssql'    => ['mssql'],
            'mysqli'   => ['mysqli'],
            'postgre'  => ['postgre'],
            'postgres' => ['postgres'],
        ];
    }

    #[DataProvider('validDrivers')]
    public function test_drivers_in_list_pass(string $driver): void
    {
        $data           = self::validDataWithoutExists();
        $data['driver'] = $driver;

        $this->assertFalse($this->makeValidator($data)->fails());
    }

    public function test_error_messages_use_custom_attributes(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Nome do Banco', $validator->errors()->first('database_name'));
        $this->assertStringContainsString('Usuário', $validator->errors()->first('username'));
        $this->assertStringContainsString('Senha', $validator->errors()->first('password'));
    }

    public function test_attributes_maps_all_fields(): void
    {
        $this->assertSame([
            'company_client_id'   => 'Empresa Cliente',
            'product_id'          => 'Produto',
            'company_code'        => 'Código da Empresa',
            'description'         => 'Descrição',
            'cnpj'                => 'CNPJ',
            'database_name'       => 'Nome do Banco',
            'host'                => 'Host',
            'driver'              => 'Driver',
            'username'            => 'Usuário',
            'password'            => 'Senha',
            'master_user'         => 'Usuário Master',
            'status'              => 'Status',
            'internal'            => 'Interno',
            'client_url'          => 'URL do Cliente',
            'activation_deadline' => 'Prazo de Ativação',
            'block_date'          => 'Data de Bloqueio',
            'activation_note'     => 'Observação de Ativação',
        ], (new ClientStoreRequest())->attributes());
    }

    private static function validData(): array
    {
        return self::validDataWithoutExists() + [
            'company_client_id' => 1,
            'product_id'        => 2,
        ];
    }

    private static function validDataWithoutExists(): array
    {
        return [
            'company_code'        => 'EMP01',
            'description'         => 'Cliente de teste',
            'database_name'       => 'banco_cliente',
            'host'                => 'localhost',
            'driver'              => 'mysqli',
            'username'            => 'sa',
            'password'            => 'secreta',
            'master_user'         => 'master',
            'status'              => '1',
            'internal'            => '0',
            'client_url'          => 'https://cliente.example.com',
            'activation_deadline' => '2026-08-01',
            'block_date'          => '2026-12-01',
            'activation_note'     => 'Observação qualquer',
        ];
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new ClientStoreRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
