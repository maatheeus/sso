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

    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new ClientStoreRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new ClientStoreRequest())->authorize());
    }

    public function test_dados_completos_validos_passam(): void
    {
        DB::table('empresas_clientes')->insert(['id' => 1, 'nome' => 'Empresa X', 'status' => 1]);
        DB::table('produtos')->insert(['id' => 2, 'nome' => 'Produto Y', 'status' => 1]);

        $this->assertFalse($this->makeValidator(self::dadosValidos())->fails());
    }

    public function test_somente_obrigatorios_passam(): void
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

    public static function camposObrigatorios(): array
    {
        return [
            'database_name' => ['database_name'],
            'username'      => ['username'],
            'password'      => ['password'],
            'status'        => ['status'],
            'internal'      => ['internal'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_ausente_reprova(string $campo): void
    {
        $dados = self::dadosValidosSemExists();
        unset($dados[$campo]);

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public static function valoresInvalidos(): array
    {
        return [
            'company_client_id nao inteiro' => ['company_client_id', 'abc'],
            'company_client_id inexistente' => ['company_client_id', 999],
            'product_id nao inteiro'        => ['product_id', 'abc'],
            'product_id inexistente'        => ['product_id', 999],
            'company_code acima de 10'      => ['company_code', str_repeat('a', 11)],
            'description acima de 50'       => ['description', str_repeat('a', 51)],
            'database_name acima de 100'    => ['database_name', str_repeat('a', 101)],
            'database_name nao string'      => ['database_name', 123],
            'host acima de 50'              => ['host', str_repeat('a', 51)],
            'driver fora da lista'          => ['driver', 'oracle'],
            'username acima de 100'         => ['username', str_repeat('a', 101)],
            'password acima de 100'         => ['password', str_repeat('a', 101)],
            'master_user acima de 10'       => ['master_user', str_repeat('a', 11)],
            'status nao booleano'           => ['status', 'ativo'],
            'internal nao booleano'         => ['internal', 'sim'],
            'client_url acima de 255'       => ['client_url', str_repeat('a', 256)],
            'activation_deadline invalida'  => ['activation_deadline', 'nao-e-data'],
            'block_date invalida'           => ['block_date', 'nao-e-data'],
            'activation_note nao string'    => ['activation_note', ['x']],
        ];
    }

    #[DataProvider('valoresInvalidos')]
    public function test_valor_invalido_reprova(string $campo, mixed $valor): void
    {
        $dados         = self::dadosValidosSemExists();
        $dados[$campo] = $valor;

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public static function driversValidos(): array
    {
        return [
            'mssql'    => ['mssql'],
            'mysqli'   => ['mysqli'],
            'postgre'  => ['postgre'],
            'postgres' => ['postgres'],
        ];
    }

    #[DataProvider('driversValidos')]
    public function test_drivers_da_lista_passam(string $driver): void
    {
        $dados           = self::dadosValidosSemExists();
        $dados['driver'] = $driver;

        $this->assertFalse($this->makeValidator($dados)->fails());
    }

    public function test_mensagens_de_erro_usam_atributos_customizados(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Nome do Banco', $validator->errors()->first('database_name'));
        $this->assertStringContainsString('Usuário', $validator->errors()->first('username'));
        $this->assertStringContainsString('Senha', $validator->errors()->first('password'));
    }

    public function test_attributes_mapeia_todos_os_campos(): void
    {
        $this->assertSame([
            'company_client_id'   => 'Empresa Cliente',
            'product_id'          => 'Produto',
            'company_code'        => 'Código da Empresa',
            'description'         => 'Descrição',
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

    private static function dadosValidos(): array
    {
        return self::dadosValidosSemExists() + [
            'company_client_id' => 1,
            'product_id'        => 2,
        ];
    }

    private static function dadosValidosSemExists(): array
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

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new ClientStoreRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
