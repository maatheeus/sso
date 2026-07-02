<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\Module;
use App\Models\Permission;
use App\Models\Screen;
use App\Models\UserGroup;
use Illuminate\Support\Collection;

final class PermissionGroupControllerTest extends FeatureTestCase
{
    public function test_visitante_e_redirecionado_para_login(): void
    {
        $this->get(route('permissions.index'))->assertRedirect(route('login'));
    }

    public function test_usuario_sem_permissao_recebe_403(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('permissions.index'))->assertForbidden();
    }

    public function test_index_lista_apenas_grupos_ativos(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);
        $active   = $this->createGroup(['nome' => 'Grupo Ativo', 'status' => 1]);
        $inactive = $this->createGroup(['nome' => 'Grupo Inativo', 'status' => 0]);

        $this->get(route('permissions.index'))
            ->assertOk()
            ->assertViewIs('permissions.index')
            ->assertViewHas('groups', function (Collection $groups) use ($active, $inactive) {
                return $groups->pluck('id')->contains($active->id)
                    && !$groups->pluck('id')->contains($inactive->id);
            });
    }

    public function test_edit_exibe_matriz_de_permissoes(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);

        [$view, $create] = $this->createAclStructure();

        $target = $this->createGroup(['nome' => 'Grupo Alvo']);
        $target->permissions()->attach($view->id);

        $this->get(route('permissions.edit', $target))
            ->assertOk()
            ->assertViewIs('permissions.edit')
            ->assertViewHas('group', fn (UserGroup $group) => $group->id === $target->id)
            ->assertViewHas('modules', fn (Collection $modules) => $modules->isNotEmpty())
            ->assertViewHas('actions', fn (Collection $actions) => $actions->contains('view') && $actions->contains('create'))
            ->assertViewHas('assigned', fn (array $assigned) => in_array($view->id, $assigned, true) && !in_array($create->id, $assigned, true));
    }

    public function test_update_sincroniza_permissoes_do_grupo(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);

        [$view, $create] = $this->createAclStructure();

        $target = $this->createGroup(['nome' => 'Grupo Alvo']);
        $target->permissions()->attach($view->id);

        $response = $this->put(route('permissions.update', $target), [
            'permissions' => [$create->id],
        ]);

        $response->assertRedirect(route('permissions.index'));
        $response->assertSessionHas('success');

        $this->assertSame([$create->id], $target->permissions()->pluck('acl_permissoes.id')->all());
        $this->assertDatabaseMissing('acl_grupo_permissao', [
            'grupo_id'     => $target->id,
            'permissao_id' => $view->id,
        ]);
    }

    public function test_update_sem_permissoes_remove_todas(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);

        [$view, $create] = $this->createAclStructure();

        $target = $this->createGroup(['nome' => 'Grupo Alvo']);
        $target->permissions()->attach([$view->id, $create->id]);

        $this->put(route('permissions.update', $target), [])
            ->assertRedirect(route('permissions.index'));

        $this->assertSame(0, $target->permissions()->count());
    }

    public function test_update_rejeita_permissao_inexistente(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);
        $target = $this->createGroup(['nome' => 'Grupo Alvo']);

        $this->from(route('permissions.edit', $target))
            ->put(route('permissions.update', $target), ['permissions' => [999999]])
            ->assertRedirect(route('permissions.edit', $target))
            ->assertSessionHasErrors(['permissions.0']);
    }

    public function test_update_e_negado_sem_permissao(): void
    {
        $this->actingAsUserWithoutPermissions();
        $target = $this->createGroup(['nome' => 'Grupo Alvo']);

        $this->put(route('permissions.update', $target), ['permissions' => []])->assertForbidden();
    }

    public function test_grupo_inexistente_retorna_404(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);

        $this->get(route('permissions.edit', 999999))->assertNotFound();
    }

    /**
     * Cria módulo/tela e permissões derivadas (slug gerado a partir da tela).
     *
     * @return array{0: Permission, 1: Permission}
     */
    private function createAclStructure(): array
    {
        $module = Module::create(['slug' => 'admin', 'nome' => 'Administração', 'ordem' => 1]);
        $screen = Screen::create(['modulo_id' => $module->id, 'slug' => 'users', 'nome' => 'Usuários', 'ordem' => 1]);

        $view   = Permission::create(['tela_id' => $screen->id, 'acao' => 'view', 'nome' => 'Visualizar Usuários']);
        $create = Permission::create(['tela_id' => $screen->id, 'acao' => 'create', 'nome' => 'Criar Usuários']);

        // Slug é derivado no evento creating: tela "users" + acao => users.view / users.create
        $this->assertSame('users.view', $view->slug);
        $this->assertSame('users.create', $create->slug);

        return [$view, $create];
    }
}
