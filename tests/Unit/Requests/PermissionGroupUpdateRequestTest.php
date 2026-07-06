<?php

declare(strict_types = 1);

namespace Tests\Unit\Requests;

use App\Http\Requests\PermissionGroupUpdateRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Validator as ValidatorInstance;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class PermissionGroupUpdateRequestTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();
    }

    public function test_authorize_denies_when_there_is_no_user(): void
    {
        $request = new PermissionGroupUpdateRequest();
        $request->setUserResolver(fn () => null);

        $this->assertFalse($request->authorize());
    }

    public function test_authorize_denies_user_without_permission(): void
    {
        DB::table('grupo_usuarios')->insert(['id' => 1, 'nome' => 'Comum', 'status' => 1]);
        DB::table('usuarios')->insert(['id' => 5, 'grupo_id' => 1, 'login' => 'comum', 'status' => 1]);

        $request = new PermissionGroupUpdateRequest();
        $request->setUserResolver(fn () => User::find(5));

        $this->assertFalse($request->authorize());
    }

    public function test_authorize_denies_user_without_group(): void
    {
        DB::table('usuarios')->insert(['id' => 6, 'grupo_id' => null, 'login' => 'orfao', 'status' => 1]);

        $request = new PermissionGroupUpdateRequest();
        $request->setUserResolver(fn () => User::find(6));

        $this->assertFalse($request->authorize());
    }

    public function test_authorize_allows_user_with_permission(): void
    {
        DB::table('grupo_usuarios')->insert(['id' => 1, 'nome' => 'Admin', 'status' => 1]);
        DB::table('acl_permissoes')->insert([
            'id'   => 10,
            'acao' => 'manage',
            'slug' => 'permissions.manage',
            'nome' => 'Gerenciar Permissões',
        ]);
        DB::table('acl_grupo_permissao')->insert(['grupo_id' => 1, 'permissao_id' => 10]);
        DB::table('usuarios')->insert(['id' => 5, 'grupo_id' => 1, 'login' => 'admin', 'status' => 1]);

        $request = new PermissionGroupUpdateRequest();
        $request->setUserResolver(fn () => User::find(5));

        $this->assertTrue($request->authorize());
    }

    public function test_empty_data_passes(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_null_permissions_passes(): void
    {
        $this->assertFalse($this->makeValidator(['permissions' => null])->fails());
    }

    public function test_permissions_with_existing_ids_passes(): void
    {
        DB::table('acl_permissoes')->insert([
            ['id' => 1, 'slug' => 'users.view', 'nome' => 'Ver Usuários', 'acao' => 'view'],
            ['id' => 2, 'slug' => 'users.edit', 'nome' => 'Editar Usuários', 'acao' => 'edit'],
        ]);

        $this->assertFalse($this->makeValidator(['permissions' => [1, 2]])->fails());
    }

    public static function invalidValues(): array
    {
        return [
            'permissions not an array' => [['permissions' => 'abc'], 'permissions'],
            'permissions integer'      => [['permissions' => 1], 'permissions'],
            'item not an integer'      => [['permissions' => ['abc']], 'permissions.0'],
            'nonexistent item'         => [['permissions' => [999]], 'permissions.0'],
        ];
    }

    #[DataProvider('invalidValues')]
    public function test_invalid_value_fails(array $data, string $field): void
    {
        $validator = $this->makeValidator($data);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($field, $validator->errors()->toArray());
    }

    public function test_attributes_maps_permissions(): void
    {
        $this->assertSame(
            ['permissions' => 'Permissões'],
            (new PermissionGroupUpdateRequest())->attributes(),
        );
    }

    private function makeValidator(array $data): ValidatorInstance
    {
        $request = new PermissionGroupUpdateRequest();

        return Validator::make($data, $request->rules(), $request->messages(), $request->attributes());
    }
}
