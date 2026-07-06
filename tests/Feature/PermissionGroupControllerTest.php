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
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('permissions.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_receives_403(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('permissions.index'))->assertForbidden();
    }

    public function test_index_lists_only_active_groups(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);
        $active   = $this->createGroup(['nome' => 'Active Group', 'status' => 1]);
        $inactive = $this->createGroup(['nome' => 'Inactive Group', 'status' => 0]);

        $this->get(route('permissions.index'))
            ->assertOk()
            ->assertViewIs('permissions.index')
            ->assertViewHas('groups', function (Collection $groups) use ($active, $inactive) {
                return $groups->pluck('id')->contains($active->id)
                    && !$groups->pluck('id')->contains($inactive->id);
            });
    }

    public function test_edit_displays_permission_matrix(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);

        [$view, $create] = $this->createAclStructure();

        $target = $this->createGroup(['nome' => 'Target Group']);
        $target->permissions()->attach($view->id);

        $this->get(route('permissions.edit', $target))
            ->assertOk()
            ->assertViewIs('permissions.edit')
            ->assertViewHas('group', fn (UserGroup $group) => $group->id === $target->id)
            ->assertViewHas('modules', fn (Collection $modules) => $modules->isNotEmpty())
            ->assertViewHas('actions', fn (Collection $actions) => $actions->contains('view') && $actions->contains('create'))
            ->assertViewHas('assigned', fn (array $assigned) => in_array($view->id, $assigned, true) && !in_array($create->id, $assigned, true));
    }

    public function test_update_syncs_group_permissions(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);

        [$view, $create] = $this->createAclStructure();

        $target = $this->createGroup(['nome' => 'Target Group']);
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

    public function test_update_without_permissions_removes_all(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);

        [$view, $create] = $this->createAclStructure();

        $target = $this->createGroup(['nome' => 'Target Group']);
        $target->permissions()->attach([$view->id, $create->id]);

        $this->put(route('permissions.update', $target), [])
            ->assertRedirect(route('permissions.index'));

        $this->assertSame(0, $target->permissions()->count());
    }

    public function test_update_rejects_nonexistent_permission(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);
        $target = $this->createGroup(['nome' => 'Target Group']);

        $this->from(route('permissions.edit', $target))
            ->put(route('permissions.update', $target), ['permissions' => [999999]])
            ->assertRedirect(route('permissions.edit', $target))
            ->assertSessionHasErrors(['permissions.0']);
    }

    public function test_update_is_denied_without_permission(): void
    {
        $this->actingAsUserWithoutPermissions();
        $target = $this->createGroup(['nome' => 'Target Group']);

        $this->put(route('permissions.update', $target), ['permissions' => []])->assertForbidden();
    }

    public function test_nonexistent_group_returns_404(): void
    {
        $this->actingAsUserWithPermissions(['permissions.manage']);

        $this->get(route('permissions.edit', 999999))->assertNotFound();
    }

    private function createAclStructure(): array
    {
        $module = Module::create(['slug' => 'admin', 'nome' => 'Administration', 'ordem' => 1]);
        $screen = Screen::create(['modulo_id' => $module->id, 'slug' => 'users', 'nome' => 'Users', 'ordem' => 1]);

        $view   = Permission::create(['tela_id' => $screen->id, 'acao' => 'view', 'nome' => 'View Users']);
        $create = Permission::create(['tela_id' => $screen->id, 'acao' => 'create', 'nome' => 'Create Users']);

        $this->assertSame('users.view', $view->slug);
        $this->assertSame('users.create', $create->slug);

        return [$view, $create];
    }
}
