<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class UserUpdateRequestTest extends TestCase
{
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        DB::table('grupo_usuarios')->insert(['id' => 1, 'nome' => 'Grupo Teste', 'status' => 1]);
    }

    public function test_authorize_retorna_true(): void
    {
        $this->assertTrue((new UserUpdateRequest())->authorize());
    }

    public function test_dados_completos_validos_passam(): void
    {
        $this->assertFalse($this->makeValidator(self::dadosValidos())->fails());
    }

    public function test_senha_e_opcional(): void
    {
        $dados = self::dadosValidos();
        unset($dados['password'], $dados['password_confirmation']);

        $this->assertFalse($this->makeValidator($dados)->fails());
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

    public function test_senha_presente_sem_confirmacao_reprova(): void
    {
        $dados = self::dadosValidos();
        unset($dados['password_confirmation']);

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_sem_rota_email_de_usuario_existente_reprova(): void
    {
        $this->criaUsuario(50, 'existente@example.com');

        $dados          = self::dadosValidos();
        $dados['email'] = 'existente@example.com';

        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertSame('Este e-mail já está em uso.', $validator->errors()->first('email'));
    }

    public function test_com_rota_ignora_o_proprio_email_do_usuario_editado(): void
    {
        $usuario = $this->criaUsuario(50, 'proprio@example.com');

        $dados          = self::dadosValidos();
        $dados['email'] = 'proprio@example.com';

        $request = $this->makeRequestComRota($usuario);

        $validator = Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_com_rota_email_de_outro_usuario_reprova(): void
    {
        $editado = $this->criaUsuario(50, 'proprio@example.com');
        $this->criaUsuario(60, 'alheio@example.com');

        $dados          = self::dadosValidos();
        $dados['email'] = 'alheio@example.com';

        $request = $this->makeRequestComRota($editado);

        $validator = Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertSame('Este e-mail já está em uso.', $validator->errors()->first('email'));
    }

    public function test_regra_de_email_inclui_o_id_do_usuario_da_rota(): void
    {
        $usuario = $this->criaUsuario(50, 'proprio@example.com');

        $rules = $this->makeRequestComRota($usuario)->rules();

        $this->assertContains('unique:usuarios,email,50', $rules['email']);
    }

    public function test_mensagens_de_erro_usam_atributos_customizados(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Nome', $validator->errors()->first('name'));
        $this->assertStringContainsString('Celular', $validator->errors()->first('phone'));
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
        ], (new UserUpdateRequest())->attributes());
    }

    public function test_messages_define_mensagem_de_email_unico(): void
    {
        $this->assertSame(
            ['email.unique' => 'Este e-mail já está em uso.'],
            (new UserUpdateRequest())->messages(),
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

    private function criaUsuario(int $id, string $email): User
    {
        DB::table('usuarios')->insert([
            'id'       => $id,
            'grupo_id' => 1,
            'login'    => 'user' . $id,
            'email'    => $email,
            'status'   => 1,
        ]);

        return User::find($id);
    }

    private function makeRequestComRota(User $usuario): UserUpdateRequest
    {
        $request = UserUpdateRequest::create('/users/' . $usuario->id, 'PUT');

        $route = new Route('PUT', '/users/{user}', []);
        $route->bind($request);
        $route->setParameter('user', $usuario);

        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new UserUpdateRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
