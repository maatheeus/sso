<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\UserStoreRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class UserStoreRequestTest extends TestCase
{
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        DB::table('grupo_usuarios')->insert(['id' => 1, 'nome' => 'Grupo Teste', 'status' => 1]);
    }

    public function test_authorize_nega_visitante(): void
    {
        $this->assertFalse((new UserStoreRequest())->authorize());
    }

    public function test_authorize_permite_usuario_autenticado(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new UserStoreRequest())->authorize());
    }

    public function test_dados_completos_validos_passam(): void
    {
        $this->assertFalse($this->makeValidator(self::dadosValidos())->fails());
    }

    public static function camposObrigatorios(): array
    {
        return [
            'name'               => ['name'],
            'username'           => ['username'],
            'email'              => ['email'],
            'phone'              => ['phone'],
            'can_access_systems' => ['can_access_systems'],
            'status'             => ['status'],
            'password'           => ['password'],
            'group_id'           => ['group_id'],
        ];
    }

    #[DataProvider('camposObrigatorios')]
    public function test_campo_obrigatorio_ausente_reprova(string $campo): void
    {
        $dados = self::dadosValidos();
        unset($dados[$campo]);

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public static function valoresInvalidos(): array
    {
        return [
            'name acima de 255'           => ['name', str_repeat('a', 256)],
            'name nao string'             => ['name', 123],
            'username acima de 255'       => ['username', str_repeat('a', 256)],
            'email invalido'              => ['email', 'nao-e-email'],
            'email acima de 255'          => ['email', str_repeat('a', 250) . '@example.com'],
            'phone acima de 255'          => ['phone', str_repeat('9', 256)],
            'can_access_systems invalido' => ['can_access_systems', '2'],
            'status nao booleano'         => ['status', 'ativo'],
            'password abaixo de 6'        => ['password', 'ab123'],
            'group_id inexistente'        => ['group_id', 999],
        ];
    }

    #[DataProvider('valoresInvalidos')]
    public function test_valor_invalido_reprova(string $campo, mixed $valor): void
    {
        $dados         = self::dadosValidos();
        $dados[$campo] = $valor;

        if ($campo === 'password') {
            $dados['password_confirmation'] = $valor;
        }

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public function test_senha_sem_confirmacao_reprova(): void
    {
        $dados = self::dadosValidos();
        unset($dados['password_confirmation']);

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_senha_com_confirmacao_divergente_reprova(): void
    {
        $dados                          = self::dadosValidos();
        $dados['password_confirmation'] = 'outra-senha';

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_email_duplicado_reprova_com_mensagem_customizada(): void
    {
        DB::table('usuarios')->insert([
            'id'       => 50,
            'grupo_id' => 1,
            'login'    => 'existente',
            'email'    => 'existente@example.com',
            'status'   => 1,
        ]);

        $dados          = self::dadosValidos();
        $dados['email'] = 'existente@example.com';

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertSame('Este e-mail já está em uso.', $validator->errors()->first('email'));
    }

    public function test_mensagens_de_erro_usam_atributos_customizados(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Nome', $validator->errors()->first('name'));
        $this->assertStringContainsString('Login', $validator->errors()->first('username'));
        $this->assertStringContainsString('E-mail', $validator->errors()->first('email'));
        $this->assertStringContainsString('Grupo', $validator->errors()->first('group_id'));
    }

    public function test_attributes_mapeia_todos_os_campos(): void
    {
        $this->assertSame([
            'name'               => 'Nome',
            'username'           => 'Login',
            'email'              => 'E-mail',
            'phone'              => 'Celular',
            'can_access_systems' => 'Acessar Sistemas',
            'status'             => 'Status',
            'password'           => 'Senha',
            'group_id'           => 'Grupo',
        ], (new UserStoreRequest())->attributes());
    }

    public function test_messages_define_mensagem_de_email_unico(): void
    {
        $this->assertSame(
            ['email.unique' => 'Este e-mail já está em uso.'],
            (new UserStoreRequest())->messages(),
        );
    }

    private static function dadosValidos(): array
    {
        return [
            'name'                  => 'Fulano de Tal',
            'username'              => 'fulano',
            'email'                 => 'fulano@example.com',
            'phone'                 => '(11) 99999-9999',
            'can_access_systems'    => '1',
            'status'                => '1',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'group_id'              => 1,
        ];
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new UserStoreRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
