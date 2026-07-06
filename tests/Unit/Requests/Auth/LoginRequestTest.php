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
    public function test_authorize_returns_true(): void
    {
        $this->assertTrue((new LoginRequest())->authorize());
    }

    public function test_valid_data_passes(): void
    {
        $validator = $this->makeValidator([
            'login'    => 'fulano',
            'password' => 'secret123',
        ]);

        $this->assertFalse($validator->fails());
    }

    public static function invalidData(): array
    {
        return [
            'login missing'    => [['password' => 'secret123'], 'login'],
            'login empty'      => [['login' => '', 'password' => 'secret123'], 'login'],
            'login null'       => [['login' => null, 'password' => 'secret123'], 'login'],
            'login not string' => [['login' => 123, 'password' => 'secret123'], 'login'],
            'login array'      => [['login' => ['a'], 'password' => 'secret123'], 'login'],
            'password missing' => [['login' => 'fulano'], 'password'],
            'password empty'   => [['login' => 'fulano', 'password' => ''], 'password'],
            'password null'    => [['login' => 'fulano', 'password' => null], 'password'],
        ];
    }

    #[DataProvider('invalidData')]
    public function test_invalid_data_fails(array $data, string $field): void
    {
        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_rules_contain_only_login_and_password(): void
    {
        $rules = (new LoginRequest())->rules();

        $this->assertSame(['login', 'password'], array_keys($rules));
        $this->assertSame(['required', 'string'], $rules['login']);
        $this->assertSame(['required'], $rules['password']);
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new LoginRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
