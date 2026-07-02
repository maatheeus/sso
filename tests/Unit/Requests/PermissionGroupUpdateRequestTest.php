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

    public function test_authorize_nega_quando_nao_ha_usuario(): void
    {
        $request = new PermissionGroupUpdateRequest();
        $request->setUserResolver(fn () => null);

        $this->assertFalse($request->authorize());
    }

    public function test_authorize_nega_usuario_sem_permissao(): void
    {
        DB::table('grupo_usuarios')->insert(['id' => 1, 'nome' => 'Comum', 'status' => 1]);
        DB::table('usuarios')->insert(['id' => 5, 'grupo_id' => 1, 'login' => 'comum', 'status' => 1]);

        $request = new PermissionGroupUpdateRequest();
        $request->setUserResolver(fn () => User::find(5));

        $this->assertFalse($request->authorize());
    }

    public function test_authorize_nega_usuario_sem_grupo(): void
    {
        DB::table('usuarios')->insert(['id' => 6, 'grupo_id' => null, 'login' => 'orfao', 'status' => 1]);

        $request = new PermissionGroupUpdateRequest();
        $request->setUserResolver(fn () => User::find(6));

        $this->assertFalse($request->authorize());
    }

    public function test_authorize_permite_usuario_com_permissao(): void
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

    public function test_dados_vazios_passam(): void
    {
        $this->assertFalse($this->makeValidator([])->fails());
    }

    public function test_permissions_nulo_passa(): void
    {
        $this->assertFalse($this->makeValidator(['permissions' => null])->fails());
    }

    public function test_permissions_com_ids_existentes_passa(): void
    {
        DB::table('acl_permissoes')->insert([
            ['id' => 1, 'slug' => 'users.view', 'nome' => 'Ver Usuários', 'acao' => 'view'],
            ['id' => 2, 'slug' => 'users.edit', 'nome' => 'Editar Usuários', 'acao' => 'edit'],
        ]);

        $this->assertFalse($this->makeValidator(['permissions' => [1, 2]])->fails());
    }

    public static function valoresInvalidos(): array
    {
        return [
            'permissions nao array' => [['permissions' => 'abc'], 'permissions'],
            'permissions inteiro'   => [['permissions' => 1], 'permissions'],
            'item nao inteiro'      => [['permissions' => ['abc']], 'permissions.0'],
            'item inexistente'      => [['permissions' => [999]], 'permissions.0'],
        ];
    }

    #[DataProvider('valoresInvalidos')]
    public function test_valor_invalido_reprova(array $dados, string $campo): void
    {
        $validator = $this->makeValidator($dados);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($campo, $validator->errors()->toArray());
    }

    public function test_attributes_mapeia_permissions(): void
    {
        $this->assertSame(
            ['permissions' => 'Permissões'],
            (new PermissionGroupUpdateRequest())->attributes(),
        );
    }

    private function makeValidator(array $dados): ValidatorInstance
    {
        $request = new PermissionGroupUpdateRequest();

        return Validator::make($dados, $request->rules(), $request->messages(), $request->attributes());
    }
}
