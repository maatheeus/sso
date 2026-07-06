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

        config()->set('auth.providers.users.salt', 'test-salt');

        $this->action = app(UpdateUserAction::class);
    }

    public function test_handle_updates_user_data(): void
    {
        $user = $this->createUser();

        $result = $this->action->handle($user, [
            'name'               => 'Updated Name',
            'username'           => 'new.login',
            'email'              => 'new@example.com',
            'phone'              => '(62) 88888-8888',
            'can_access_systems' => '0',
            'status'             => '0',
            'group_id'           => '9',
        ]);

        $this->assertSame($user->id, $result->id);

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame('Updated Name', $fresh->nome);
        $this->assertSame('new.login', $fresh->login);
        $this->assertSame('new@example.com', $fresh->email);
        $this->assertSame('(62) 88888-8888', $fresh->celular);
        $this->assertSame(0, (int) $fresh->acessarSistemas);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame(9, (int) $fresh->grupo_id);
    }

    public function test_handle_without_password_keeps_current_password(): void
    {
        $user        = $this->createUser();
        $oldPassword = $user->senha;

        $this->action->handle($user, $this->validData());

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame($oldPassword, $fresh->senha);
    }

    public function test_handle_with_password_regenerates_hash_using_new_name(): void
    {
        $user = $this->createUser();

        $this->action->handle($user, $this->validData([
            'name'     => 'Updated Name',
            'password' => 'new-password',
        ]));

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame(md5('Updated Name' . 'test-salt' . 'new-password'), $fresh->senha);
    }

    public function test_handle_does_not_change_creation_date(): void
    {
        $user            = $this->createUser();
        $createdOriginal = $user->created;

        $this->action->handle($user, $this->validData());

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    private function createUser(): User
    {
        $user                  = new User();
        $user->nome            = 'John Doe';
        $user->login           = 'johndoe';
        $user->email           = 'johndoe@example.com';
        $user->celular         = '(11) 99999-9999';
        $user->acessarSistemas = 1;
        $user->status          = 1;
        $user->grupo_id        = 2;
        $user->senha           = md5('John Doe' . 'test-salt' . 'old-password');
        $user->created         = '2020-01-01 00:00:00';

        $user->save();

        return $user;
    }

    private function validData(array $overrides = []): array
    {
        return array_merge([
            'name'               => 'John Doe',
            'username'           => 'johndoe',
            'email'              => 'johndoe@example.com',
            'phone'              => '(11) 99999-9999',
            'can_access_systems' => '1',
            'status'             => '1',
            'group_id'           => '2',
        ], $overrides);
    }
}
