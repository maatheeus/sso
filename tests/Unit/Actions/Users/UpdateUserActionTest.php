<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Users;

use App\Actions\Users\UpdateUserAction;
use App\Models\User;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class UpdateUserActionTest extends TestCase
{
    use CreatesLegacyTables;

    private UpdateUserAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        config()->set('auth.providers.users.salt', 'salt-de-teste');

        $this->action = app(UpdateUserAction::class);
    }

    public function test_handle_atualiza_dados_do_usuario(): void
    {
        $user = $this->createUsuario();

        $result = $this->action->handle($user, [
            'name'               => 'Nome Atualizado',
            'username'           => 'novo.login',
            'email'              => 'novo@example.com',
            'phone'              => '(62) 88888-8888',
            'can_access_systems' => '0',
            'status'             => '0',
            'group_id'           => '9',
        ]);

        $this->assertSame($user->id, $result->id);

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame('Nome Atualizado', $fresh->nome);
        $this->assertSame('novo.login', $fresh->login);
        $this->assertSame('novo@example.com', $fresh->email);
        $this->assertSame('(62) 88888-8888', $fresh->celular);
        $this->assertSame(0, (int) $fresh->acessarSistemas);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame(9, (int) $fresh->grupo_id);
    }

    public function test_handle_sem_senha_mantem_a_senha_atual(): void
    {
        $user        = $this->createUsuario();
        $senhaAntiga = $user->senha;

        $this->action->handle($user, $this->validData());

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame($senhaAntiga, $fresh->senha);
    }

    public function test_handle_com_senha_regera_o_hash_usando_o_novo_nome(): void
    {
        $user = $this->createUsuario();

        $this->action->handle($user, $this->validData([
            'name'     => 'Nome Atualizado',
            'password' => 'nova-senha',
        ]));

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame(md5('Nome Atualizado' . 'salt-de-teste' . 'nova-senha'), $fresh->senha);
    }

    public function test_handle_nao_altera_a_data_de_criacao(): void
    {
        $user            = $this->createUsuario();
        $createdOriginal = $user->created;

        $this->action->handle($user, $this->validData());

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    private function createUsuario(): User
    {
        $user                  = new User();
        $user->nome            = 'Fulano de Tal';
        $user->login           = 'fulano';
        $user->email           = 'fulano@example.com';
        $user->celular         = '(11) 99999-9999';
        $user->acessarSistemas = 1;
        $user->status          = 1;
        $user->grupo_id        = 2;
        $user->senha           = md5('Fulano de Tal' . 'salt-de-teste' . 'senha-antiga');
        $user->created         = '2020-01-01 00:00:00';

        $user->save();

        return $user;
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name'               => 'Fulano de Tal',
            'username'           => 'fulano',
            'email'              => 'fulano@example.com',
            'phone'              => '(11) 99999-9999',
            'can_access_systems' => '1',
            'status'             => '1',
            'group_id'           => '2',
        ], $overrides);
    }
}
