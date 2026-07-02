<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests\Auth;

use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginRequestTest extends TestCase
{
    public function test_authorize_retorna_true(): void
    {
        $this->assertTrue((new LoginRequest())->authorize());
    }

    public function test_dados_validos_passam(): void
    {
        $validator = $this->makeValidator([
            'login'    => 'fulano',
            'password' => 'secret123',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function dadosInvalidos(): array
    {
        return [
            'login ausente'    => [['password' => 'secret123'], 'login'],
            'login vazio'      => [['login' => '', 'password' => 'secret123'], 'login'],
            'login nulo'       => [['login' => null, 'password' => 'secret123'], 'login'],
            'login nao string' => [['login' => 123, 'password' => 'secret123'], 'login'],
            'login array'      => [['login' => ['a'], 'password' => 'secret123'], 'login'],
            'password ausente' => [['login' => 'fulano'], 'password'],
            'password vazio'   => [['login' => 'fulano', 'password' => ''], 'password'],
            'password nulo'    => [['login' => 'fulano', 'password' => null], 'password'],
        ];
    }

    #[DataProvider('dadosInvalidos')]
    public function test_dados_invalidos_reprovam(array $dados, string $campo): void
    {
        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public function test_regras_contem_apenas_login_e_senha(): void
    {
        $rules = (new LoginRequest())->rules();

        $this->assertSame(['login', 'password'], array_keys($rules));
        $this->assertSame(['required', 'string'], $rules['login']);
        $this->assertSame(['required'], $rules['password']);
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new LoginRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
