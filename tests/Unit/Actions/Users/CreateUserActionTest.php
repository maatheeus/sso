<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Users;

use App\Actions\Users\CreateUserAction;
use App\Models\User;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class CreateUserActionTest extends TestCase
{
    use CreatesLegacyTables;

    private CreateUserAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        config()->set('auth.providers.users.salt', 'test-salt');

        $this->action = app(CreateUserAction::class);
    }

    public function test_handle_creates_user_in_database(): void
    {
        $user = $this->action->handle([
            'name'               => 'John Doe',
            'username'           => 'johndoe',
            'email'              => 'johndoe@example.com',
            'phone'              => '(11) 99999-9999',
            'can_access_systems' => '1',
            'status'             => '1',
            'password'           => 'secret123',
            'group_id'           => '2',
        ]);

        $this->assertInstanceOf(User::class, $user);
        $this->assertTrue($user->exists);

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame('John Doe', $fresh->nome);
        $this->assertSame('johndoe', $fresh->login);
        $this->assertSame('johndoe@example.com', $fresh->email);
        $this->assertSame('(11) 99999-9999', $fresh->celular);
        $this->assertSame(1, (int) $fresh->acessarSistemas);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(2, (int) $fresh->grupo_id);
        $this->assertNotNull($fresh->created);
    }

    public function test_handle_generates_password_hash_with_name_and_salt(): void
    {
        $user = $this->action->handle($this->validData(['password' => 'secret123']));

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame(md5('John Doe' . 'test-salt' . 'secret123'), $fresh->senha);
    }

    public function test_handle_without_password_leaves_password_null(): void
    {
        $user = $this->action->handle($this->validData());

        $fresh = User::query()->findOrFail($user->id);

        $this->assertNull($fresh->senha);
    }

    public function test_handle_converts_disabled_status_and_access(): void
    {
        $user = $this->action->handle($this->validData([
            'can_access_systems' => '0',
            'status'             => '0',
        ]));

        $fresh = User::query()->findOrFail($user->id);

        $this->assertSame(0, (int) $fresh->acessarSistemas);
        $this->assertSame(0, (int) $fresh->status);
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
