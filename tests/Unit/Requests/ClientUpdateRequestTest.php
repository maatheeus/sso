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

    public function test_estende_o_store_request(): void
    {
        $this->assertInstanceOf(ClientStoreRequest::class, new ClientUpdateRequest());
    }

    public function test_nao_expoe_campos_de_conexao(): void
    {
        $rules = (new ClientUpdateRequest())->rules();

        $this->assertArrayNotHasKey('database_name', $rules);
        $this->assertArrayNotHasKey('host', $rules);
        $this->assertArrayNotHasKey('driver', $rules);
        $this->assertArrayNotHasKey('username', $rules);
        $this->assertArrayNotHasKey('password', $rules);
        $this->assertArrayNotHasKey('master_user', $rules);
    }

    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new ClientUpdateRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new ClientUpdateRequest())->authorize());
    }

    public function test_dados_completos_validos_passam(): void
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

    public function test_somente_obrigatorios_passam(): void
    {
        $validator = $this->makeValidator([
            'status'   => '0',
            'internal' => '1',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function camposObrigatorios(): array
    {
        return [
            'status'   => ['status'],
            'internal' => ['internal'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_ausente_reprova(string $campo): void
    {
        $dados = ['status' => '1', 'internal' => '0'];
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
        $dados         = ['status' => '1', 'internal' => '0'];
        $dados[$campo] = $valor;

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public function test_herda_atributos_customizados_do_store(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Status', $validator->errors()->first('status'));
        $this->assertStringContainsString('Interno', $validator->errors()->first('internal'));
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new ClientUpdateRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
