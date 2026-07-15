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

    public function test_authorize_returns_true(): void
    {
        $this->assertTrue((new UserUpdateRequest())->authorize());
    }

    public function test_complete_valid_data_passes(): void
    {
        $this->assertFalse($this->makeValidator(self::validData())->fails());
    }

    public function test_password_is_optional(): void
    {
        $data = self::validData();
        unset($data['password'], $data['password_confirmation']);

        $this->assertFalse($this->makeValidator($data)->fails());
    }

    public static function requiredFields(): array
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

    #[DataProvider('requiredFields')]
    public function test_missing_required_field_fails(string $field): void
    {
        $data = self::validData();
        unset($data[$field]);

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public static function invalidValues(): array
    {
        return [
            'name above 255'             => ['name', str_repeat('a', 256)],
            'username above 255'         => ['username', str_repeat('a', 256)],
            'invalid email'              => ['email', 'nao-e-email'],
            'email above 255'            => ['email', str_repeat('a', 250) . '@example.com'],
            'phone above 255'            => ['phone', str_repeat('9', 256)],
            'invalid can_access_systems' => ['can_access_systems', '2'],
            'status not boolean'         => ['status', 'ativo'],
            'password below 6'           => ['password', 'ab123'],
            'nonexistent group_id'       => ['group_id', 999],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_value_fails(string $field, mixed $value): void
    {
        $data         = self::validData();
        $data[$field] = $value;

        if ($field === 'password') {
            $data['password_confirmation'] = $value;
        }

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_password_present_without_confirmation_fails(): void
    {
        $data = self::validData();
        unset($data['password_confirmation']);

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_without_route_email_of_existing_user_fails(): void
    {
        $this->createUser(50, 'existing@example.com');

        $data          = self::validData();
        $data['email'] = 'existing@example.com';

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertSame('Este e-mail já está em uso.', $validator->errors()->first('email'));
    }

    public function test_with_route_ignores_the_edited_users_own_email(): void
    {
        $user = $this->createUser(50, 'own@example.com');

        $data          = self::validData();
        $data['email'] = 'own@example.com';

        $request = $this->makeRequestWithRoute($user, $data);

        $validator = Validator::make($data, $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_with_route_email_of_another_user_fails(): void
    {
        $edited = $this->createUser(50, 'own@example.com');
        $this->createUser(60, 'other@example.com');

        $data          = self::validData();
        $data['email'] = 'other@example.com';

        $request = $this->makeRequestWithRoute($edited, $data);

        $validator = Validator::make($data, $request->rules(), $request->messages(), $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertSame('Este e-mail já está em uso.', $validator->errors()->first('email'));
    }

    public function test_update_without_changing_email_passes_even_with_legacy_duplicate(): void
    {
        $edited = $this->createUser(50, 'shared@example.com');
        $this->createUser(60, 'shared@example.com');

        $data          = self::validData();
        $data['email'] = 'shared@example.com';

        $request = $this->makeRequestWithRoute($edited, $data);

        $validator = Validator::make($data, $request->rules(), $request->messages(), $request->attributes());

        $this->assertFalse($validator->fails());
    }

    public function test_email_rule_includes_the_route_users_id(): void
    {
        $user = $this->createUser(50, 'own@example.com');

        $data          = self::validData();
        $data['email'] = 'changed@example.com';

        $rules = $this->makeRequestWithRoute($user, $data)->rules();

        $this->assertContains('unique:usuarios,email,50', $rules['email']);
    }

    public function test_error_messages_use_custom_attributes(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Nome', $validator->errors()->first('name'));
        $this->assertStringContainsString('Celular', $validator->errors()->first('phone'));
    }

    public function test_attributes_maps_all_fields(): void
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

    public function test_messages_defines_unique_email_message(): void
    {
        $this->assertSame(
            ['email.unique' => 'Este e-mail já está em uso.'],
            (new UserUpdateRequest())->messages(),
        );
    }

    private static function validData(): array
    {
        return [
            'name'                  => 'John Doe',
            'username'              => 'johndoe',
            'email'                 => 'johndoe@example.com',
            'phone'                 => '(11) 99999-9999',
            'can_access_systems'    => '1',
            'status'                => '1',
            'password'              => 'secret123',
            'password_confirmation' => 'secret123',
            'group_id'              => 1,
        ];
    }

    private function createUser(int $id, string $email): User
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

    private function makeRequestWithRoute(User $user, array $data = []): UserUpdateRequest
    {
        $request = UserUpdateRequest::create('/users/' . $user->id, 'PUT', $data);

        $route = new Route('PUT', '/users/{user}', []);
        $route->bind($request);
        $route->setParameter('user', $user);

        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new UserUpdateRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
