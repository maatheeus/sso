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

    public function test_authorize_denies_guest(): void
    {
        $this->assertFalse((new UserStoreRequest())->authorize());
    }

    public function test_authorize_allows_authenticated_user(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $this->assertTrue((new UserStoreRequest())->authorize());
    }

    public function test_complete_valid_data_passes(): void
    {
        $this->assertFalse($this->makeValidator(self::validData())->fails());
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
            'password'           => ['password'],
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
            'name not a string'          => ['name', 123],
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

    public function test_password_without_confirmation_fails(): void
    {
        $data = self::validData();
        unset($data['password_confirmation']);

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_password_with_mismatched_confirmation_fails(): void
    {
        $data                          = self::validData();
        $data['password_confirmation'] = 'another-password';

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('password', $validator->errors()->toArray());
    }

    public function test_duplicate_email_fails_with_custom_message(): void
    {
        DB::table('usuarios')->insert([
            'id'       => 50,
            'grupo_id' => 1,
            'login'    => 'existing',
            'email'    => 'existing@example.com',
            'status'   => 1,
        ]);

        $data          = self::validData();
        $data['email'] = 'existing@example.com';

        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertSame('Este e-mail já está em uso.', $validator->errors()->first('email'));
    }

    public function test_error_messages_use_custom_attributes(): void
    {
        $validator = $this->makeValidator([]);

        $this->assertStringContainsString('Nome', $validator->errors()->first('name'));
        $this->assertStringContainsString('Login', $validator->errors()->first('username'));
        $this->assertStringContainsString('E-mail', $validator->errors()->first('email'));
        $this->assertStringContainsString('Grupo', $validator->errors()->first('group_id'));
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
        ], (new UserStoreRequest())->attributes());
    }

    public function test_messages_defines_unique_email_message(): void
    {
        $this->assertSame(
            ['email.unique' => 'Este e-mail já está em uso.'],
            (new UserStoreRequest())->messages(),
        );
    }

    public function test_validated_sanitizes_text_but_preserves_password(): void
    {
        $user     = new User();
        $user->id = 1;
        $this->actingAs($user);

        $data                          = self::validData();
        $data['name']                  = '  <script>alert(1)</script>John Doe  ';
        $data['password']              = '  secret123  ';
        $data['password_confirmation'] = '  secret123  ';

        $request = UserStoreRequest::create('/users', 'POST', $data);
        $request->setContainer($this->app);
        $request->setRedirector($this->app->make('redirect'));
        $request->validateResolved();

        $validated = $request->validated();

        $this->assertSame('alert(1)John Doe', $validated['name']);
        $this->assertSame('  secret123  ', $validated['password']);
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

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new UserStoreRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
