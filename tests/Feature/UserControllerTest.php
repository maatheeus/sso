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

    public function test_visitante_e_redirecionado_para_login(): void
    {
        $this->get(route('users.index'))->assertRedirect(route('login'));
    }

    public function test_usuario_sem_permissao_recebe_403_no_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_index_lista_usuarios(): void
    {
        $me = $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('users.index'))
            ->assertOk()
            ->assertViewIs('users.index')
            ->assertViewHas('users', fn (LengthAwarePaginator $users) => $users->pluck('id')->contains($me->id))
            ->assertViewHas('total', 1)
            ->assertSee($me->nome);
    }

    public function test_index_filtra_por_nome_e_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createUser($this->group, ['nome' => 'Alice Ativa', 'status' => 1]);
        $this->createUser($this->group, ['nome' => 'Alice Inativa', 'status' => 0]);

        $this->get(route('users.index', ['name' => 'Alice', 'status' => 'ativo']))
            ->assertOk()
            ->assertViewHas('users', function (LengthAwarePaginator $users) {
                return $users->count() === 1 && $users->first()->nome === 'Alice Ativa';
            })
            ->assertViewHas('name', 'Alice')
            ->assertViewHas('status', 'ativo');
    }

    public function test_index_ordena_por_nome_ascendente(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createUser($this->group, ['nome' => 'Zuleide']);
        $this->createUser($this->group, ['nome' => 'Abel']);

        $this->get(route('users.index', ['orderBy' => 'nome', 'order' => 'asc']))
            ->assertOk()
            ->assertViewHas('users', fn (LengthAwarePaginator $users) => $users->first()->nome === 'Abel');
    }

    public function test_index_rejeita_filtros_invalidos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('users.index'))
            ->get(route('users.index', ['status' => 'errado', 'orderBy' => 'hack', 'order' => 'x']))
            ->assertRedirect(route('users.index'))
            ->assertSessionHasErrors(['status', 'orderBy', 'order']);
    }

    public function test_create_exibe_formulario_com_grupos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('users.create'))
            ->assertOk()
            ->assertViewIs('users.create')
            ->assertViewHas('groups');
    }

    public function test_create_e_negado_sem_permissao_de_criacao(): void
    {
        $this->actingAsUserWithPermissions(['users.view']);

        $this->get(route('users.create'))->assertForbidden();
    }

    public function test_store_cria_usuario_com_senha_legada(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $response = $this->post(route('users.store'), [
            'name'                  => 'Maria Souza',
            'username'              => 'maria.souza',
            'email'                 => 'maria.souza@example.com',
            'phone'                 => '(62) 98888-7777',
            'can_access_systems'    => '1',
            'status'                => '1',
            'password'              => 'senha-nova',
            'password_confirmation' => 'senha-nova',
            'group_id'              => $this->group->id,
        ]);

        $response->assertRedirect(route('users.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('usuarios', [
            'nome'     => 'Maria Souza',
            'login'    => 'maria.souza',
            'email'    => 'maria.souza@example.com',
            'grupo_id' => $this->group->id,
        ]);

        // PasswordService usa o NOME (não o login) para compor o hash
        $stored = User::query()->where('login', 'maria.souza')->value('senha');
        $this->assertSame(md5('Maria Souza' . $this->legacySalt() . 'senha-nova'), $stored);
    }

    public function test_store_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('users.create'))
            ->post(route('users.store'), [])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['name', 'username', 'email', 'phone', 'can_access_systems', 'status', 'password', 'group_id']);

        $this->assertDatabaseCount('usuarios', 1);
    }

    public function test_store_rejeita_email_duplicado_e_senha_nao_confirmada(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createUser($this->group, ['email' => 'repetido@example.com']);

        $this->from(route('users.create'))
            ->post(route('users.store'), [
                'name'                  => 'Outro Usuário',
                'username'              => 'outro.usuario',
                'email'                 => 'repetido@example.com',
                'phone'                 => '(62) 90000-0000',
                'can_access_systems'    => '0',
                'status'                => '1',
                'password'              => 'senha-nova',
                'password_confirmation' => 'diferente',
                'group_id'              => $this->group->id,
            ])
            ->assertRedirect(route('users.create'))
            ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_show_exibe_usuario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->get(route('users.show', $target))
            ->assertOk()
            ->assertViewIs('users.show')
            ->assertViewHas('user', fn (User $user) => $user->id === $target->id);
    }

    public function test_edit_exibe_formulario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->get(route('users.edit', $target))
            ->assertOk()
            ->assertViewIs('users.edit')
            ->assertViewHas('user')
            ->assertViewHas('groups');
    }

    public function test_update_altera_dados_sem_trocar_senha(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target      = $this->createUser($this->group);
        $senhaAntiga = $target->senha;

        $response = $this->put(route('users.update', $target), [
            'name'               => 'Nome Alterado',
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
        $this->assertSame('Nome Alterado', $target->nome);
        $this->assertSame($senhaAntiga, $target->senha);
    }

    public function test_update_com_senha_gera_novo_hash(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->put(route('users.update', $target), [
            'name'                  => 'Nome Alterado',
            'username'              => $target->login,
            'email'                 => $target->email,
            'phone'                 => '(62) 91111-2222',
            'can_access_systems'    => '1',
            'status'                => '1',
            'password'              => 'senha-trocada',
            'password_confirmation' => 'senha-trocada',
            'group_id'              => $this->group->id,
        ])->assertRedirect(route('users.index'));

        $target->refresh();
        $this->assertSame(md5('Nome Alterado' . $this->legacySalt() . 'senha-trocada'), $target->senha);
    }

    public function test_update_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->from(route('users.edit', $target))
            ->put(route('users.update', $target), [
                'name'               => 'Nome',
                'username'           => 'login',
                'email'              => 'nao-e-email',
                'phone'              => '(62) 91111-2222',
                'can_access_systems' => '5',
                'status'             => '1',
                'group_id'           => 999999,
            ])
            ->assertRedirect(route('users.edit', $target))
            ->assertSessionHasErrors(['email', 'can_access_systems', 'group_id']);
    }

    public function test_destroy_remove_outro_usuario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $target = $this->createUser($this->group);

        $this->delete(route('users.destroy', $target))
            ->assertRedirect(route('users.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('usuarios', ['id' => $target->id]);
    }

    public function test_usuario_nao_pode_excluir_a_si_mesmo(): void
    {
        $me = $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->delete(route('users.destroy', $me))->assertForbidden();

        $this->assertDatabaseHas('usuarios', ['id' => $me->id]);
    }

    public function test_destroy_e_negado_sem_permissao_de_exclusao(): void
    {
        $this->actingAsUserWithPermissions(['users.view']);
        $target = $this->createUser($this->group);

        $this->delete(route('users.destroy', $target))->assertForbidden();

        $this->assertDatabaseHas('usuarios', ['id' => $target->id]);
    }
}
