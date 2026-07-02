<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\User;
use App\Models\UserGroup;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

abstract class FeatureTestCase extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    protected static int $sequence = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();
        $this->createDomainTables();
    }

    protected function createGroup(array $overrides = []): UserGroup
    {
        return UserGroup::create(array_merge([
            'tipo'      => 1,
            'nome'      => 'Grupo Teste ' . ++self::$sequence,
            'descricao' => 'Grupo criado nos testes',
            'created'   => now(),
            'status'    => 1,
        ], $overrides));
    }

    /**
     * Cria as permissões (acl_permissoes) e vincula ao grupo via pivô acl_grupo_permissao.
     *
     * @param list<string> $slugs
     */
    protected function grantPermissions(UserGroup $group, array $slugs): void
    {
        foreach ($slugs as $slug) {
            $parts = explode('.', $slug);

            $permission = Permission::query()->firstOrCreate(
                ['slug' => $slug],
                ['acao' => end($parts), 'nome' => $slug],
            );

            $group->permissions()->syncWithoutDetaching([$permission->id]);
        }

        UserGroup::flushPermissionCache($group->id);
    }

    /**
     * Cria um usuário legado com senha md5(login . salt . senhaPlana).
     */
    protected function createUser(?UserGroup $group = null, array $overrides = [], string $plainPassword = 'senha-secreta'): User
    {
        $sequence = ++self::$sequence;

        $user = new User();
        $user->fill(array_merge([
            'nome'            => 'Usuário Teste ' . $sequence,
            'login'           => 'usuario.teste' . $sequence,
            'email'           => 'usuario' . $sequence . '@example.com',
            'celular'         => '(62) 99999-9999',
            'acessarSistemas' => 1,
            'status'          => 1,
            'grupo_id'        => $group?->id,
            'created'         => now(),
        ], $overrides));

        $user->senha = md5($user->login . $this->legacySalt() . $plainPassword);
        $user->save();

        return $user->refresh();
    }

    /**
     * Cria grupo + usuário com as permissões informadas e autentica.
     *
     * @param list<string> $slugs
     */
    protected function actingAsUserWithPermissions(array $slugs): User
    {
        $group = $this->createGroup();
        $this->grantPermissions($group, $slugs);

        $user = $this->createUser($group);
        $this->actingAs($user);

        return $user;
    }

    protected function actingAsUserWithoutPermissions(): User
    {
        $user = $this->createUser($this->createGroup());
        $this->actingAs($user);

        return $user;
    }

    protected function legacySalt(): string
    {
        return (string) (env('LEGACY_PASSWORD_SALT') ?? config('auth.providers.users.salt', ''));
    }
}
