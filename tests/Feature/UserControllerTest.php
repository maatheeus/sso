<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Pagination\LengthAwarePaginator;

final class UserControllerTest extends FeatureTestCase
{
    private const PERMISSIONS = ['users.view', 'users.create', 'users.update', 'users.delete'];

    private UserGroup $group;

    protected function setUp(): void
    {
        parent::setUp();

        $this->group = $this->createGroup();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_receives_403_on_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_index_lists_users(): void
    {
        $me = $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertViewIs('users.index')
            ->assertViewHas('users', fn (LengthAwarePaginator $users) => $users->pluck('id')->contains($me->id))
            ->assertViewHas('total', 1)
            ->assertSee($me->nome);
    }

    public function test_index_filters_by_name_and_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createUser($this->group, ['nome' => 'Active Alice', 'status' => 1]);
        $this->createUser($this->group, ['nome' => 'Inactive Alice', 'status' => 0]);

        $this->get(route('users.index', ['name' => 'Alice', 'status' => 'ativo']))
            ->assertOk()
            ->assertViewHas('users', function (LengthAwarePaginator $users) {
                return $users->count() === 1 && $users->first()->nome === 'Active Alice';
            })
            ->assertViewHas('name', 'Alice')
            ->assertViewHas('status', 'ativo');
    }

    public function test_index_orders_by_name_ascending(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createUser($this->group, ['nome' => 'Zoe']);
        $this->createUser($this->group, ['nome' => 'Abel']);

        $this->get(route('users.index', ['orderBy' => 'nome', 'order' => 'asc']))
            ->assertOk()
            ->assertViewHas('users', fn (LengthAwarePaginator $users) => $users->first()->nome === 'Abel');
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('users.index'))
            ->get(route('users.index', ['status' => 'errado', 'orderBy' => 'hack', 'order' => 'x']))
            ->assertRedirect(route('users.index'))
            ->assertSessionHasErrors(['status', 'orderBy', 'order']);
    }

    public function test_create_displays_form_with_groups(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('users.create'))
            ->assertOk()
            ->assertViewIs('users.create')
            ->assertViewHas('groups');
    }

    public function test_create_is_denied_without_create_permission(): void
    {
        $this->actingAsUserWithPermissions(['users.view']);

        $this->get(route('users.create'))->assertForbidden();
    }

    public function test_store_creates_user_with_legacy_password(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $response = $this->post(route('users.store'), [
            'name'                  => 'Mary Smith',
            'username'              => 'mary.smith',
            'email'                 => 'mary.smith@example.com',
            'phone'                 => '(62) 98888-7777',
            'can_access_systems'    => '1',
            'status'                => '1',
            'password'              => 'new-password',
            'password_confirmation' => 'new-password',
            'group_id'              => $this->group->id,
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('usuarios', [
            'nome'     => 'Mary Smith',
            'login'    => 'mary.smith',
            'email'    => 'mary.smith@example.com',
            'grupo_id' => $this->group->id,
        ]);

        $stored = User::query()->where('login', 'mary.smith')->value('senha');
        $this->assertSame(md5('Mary Smith' . $this->legacySalt() . 'new-password'), $stored);
    }

    public function test_store_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('users.create'))
            ->post(route('users.store'), [])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['name', 'username', 'email', 'phone', 'can_access_systems', 'status', 'password', 'group_id']);

        $this->assertDatabaseCount('usuarios', 1);
    }

    public function test_store_rejects_duplicate_email_and_unconfirmed_password(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createUser($this->group, ['email' => 'duplicate@example.com']);

        $this->from(route('users.create'))
            ->post(route('users.store'), [
                'name'                  => 'Another User',
                'username'              => 'another.user',
                'email'                 => 'duplicate@example.com',
                'phone'                 => '(62) 90000-0000',
                'can_access_systems'    => '0',
                'status'                => '1',
                'password'              => 'new-password',
                'password_confirmation' => 'different',
                'group_id'              => $this->group->id,
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_show_displays_user(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->get(route('users.show', $target))
            ->assertOk()
            ->assertViewIs('users.show')
            ->assertViewHas('user', fn (User $user) => $user->id === $target->id);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->get(route('users.edit', $target))
            ->assertOk()
            ->assertViewIs('users.edit')
            ->assertViewHas('user')
            ->assertViewHas('groups');
    }

    public function test_update_changes_data_without_changing_password(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target      = $this->createUser($this->group);
        $oldPassword = $target->senha;

        $response = $this->put(route('users.update', $target), [
            'name'               => 'Changed Name',
            'username'           => $target->login,
            'email'              => $target->email,
            'phone'              => '(62) 91111-2222',
            'can_access_systems' => '0',
            'status'             => '0',
            'group_id'           => $this->group->id,
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $target->refresh();
        $this->assertSame('Changed Name', $target->nome);
        $this->assertSame($oldPassword, $target->senha);
    }

    public function test_update_with_password_generates_new_hash(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->put(route('users.update', $target), [
            'name'                  => 'Changed Name',
            'username'              => $target->login,
            'email'                 => $target->email,
            'phone'                 => '(62) 91111-2222',
            'can_access_systems'    => '1',
            'status'                => '1',
            'password'              => 'changed-password',
            'password_confirmation' => 'changed-password',
            'group_id'              => $this->group->id,
        ])->assertRedirect(route('users.index'));

        $target->refresh();
        $this->assertSame(md5('Changed Name' . $this->legacySalt() . 'changed-password'), $target->senha);
    }

    public function test_update_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->from(route('users.edit', $target))
            ->put(route('users.update', $target), [
                'name'               => 'Name',
                'username'           => 'login',
                'email'              => 'not-an-email',
                'phone'              => '(62) 91111-2222',
                'can_access_systems' => '5',
                'status'             => '1',
                'group_id'           => 999999,
            ])
            ->assertRedirect(route('users.edit', $target))
            ->assertSessionHasErrors(['email', 'can_access_systems', 'group_id']);
    }

    public function test_destroy_removes_another_user(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->delete(route('users.destroy', $target))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('usuarios', ['id' => $target->id]);
    }

    public function test_user_cannot_delete_themselves(): void
    {
        $me = $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->delete(route('users.destroy', $me))->assertForbidden();

        $this->assertDatabaseHas('usuarios', ['id' => $me->id]);
    }

    public function test_destroy_is_denied_without_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['users.view']);
        $target = $this->createUser($this->group);

        $this->delete(route('users.destroy', $target))->assertForbidden();

        $this->assertDatabaseHas('usuarios', ['id' => $target->id]);
    }
}
