<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Data\Dto\UserDTO;
use App\Models\User;
use App\Repositories\UserRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class UserRepositoryTest extends TestCase
{
    use CreatesLegacyTables;

    private UserRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        config()->set('auth.providers.users.salt', 'salt-teste');

        $this->repository = app(UserRepository::class);
    }

    private function makeUser(array $overrides = []): User
    {
        static $sequence = 0;
        $sequence++;

        return User::create(array_merge([
            'nome'            => 'Usuario ' . $sequence,
            'login'           => 'usuario' . $sequence,
            'email'           => 'usuario' . $sequence . '@example.com',
            'celular'         => '(11) 99999-000' . $sequence,
            'acessarSistemas' => 1,
            'status'          => true,
            'grupo_id'        => 1,
            'created'         => '2026-01-0' . min($sequence, 9) . ' 00:00:00',
        ], $overrides));
    }

    private function makeDto(array $overrides = []): UserDTO
    {
        return UserDTO::fromArray(array_merge([
            'name'               => 'Fulano de Tal',
            'username'           => 'fulano',
            'email'              => 'fulano@example.com',
            'phone'              => '(11) 98888-7777',
            'can_access_systems' => '1',
            'status'             => '1',
            'group_id'           => '2',
        ], $overrides));
    }

    public function test_paginate_without_filters_orders_by_created_desc(): void
    {
        $old    = $this->makeUser(['created' => '2026-01-01 00:00:00']);
        $recent = $this->makeUser(['created' => '2026-03-01 00:00:00']);
        $middle = $this->makeUser(['created' => '2026-02-01 00:00:00']);

        $result = $this->repository->paginateWithFilters();

        $this->assertSame(3, $result->total());
        $this->assertSame(10, $result->perPage());
        $this->assertSame(1, $result->currentPage());
        $this->assertSame(
            [$recent->id, $middle->id, $old->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_orders_by_created_asc(): void
    {
        $old    = $this->makeUser(['created' => '2026-01-01 00:00:00']);
        $recent = $this->makeUser(['created' => '2026-03-01 00:00:00']);

        $result = $this->repository->paginateWithFilters(['order' => 'asc']);

        $this->assertSame(
            [$old->id, $recent->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_filters_by_name_using_like(): void
    {
        $maria = $this->makeUser(['nome' => 'Maria da Silva']);
        $this->makeUser(['nome' => 'Joao Souza']);

        $result = $this->repository->paginateWithFilters(['name' => 'aria']);

        $this->assertSame(1, $result->total());
        $this->assertSame($maria->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_active_status(): void
    {
        $active = $this->makeUser(['status' => true]);
        $this->makeUser(['status' => false]);

        $result = $this->repository->paginateWithFilters(['status' => 'ativo']);

        $this->assertSame(1, $result->total());
        $this->assertSame($active->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_inactive_status(): void
    {
        $this->makeUser(['status' => true]);
        $inactive = $this->makeUser(['status' => false]);

        $result = $this->repository->paginateWithFilters(['status' => 'inativo']);

        $this->assertSame(1, $result->total());
        $this->assertSame($inactive->id, $result->getCollection()->first()->id);
    }

    public function test_unknown_status_does_not_filter(): void
    {
        $this->makeUser(['status' => true]);
        $this->makeUser(['status' => false]);

        $result = $this->repository->paginateWithFilters(['status' => 'todos']);

        $this->assertSame(2, $result->total());
    }

    public function test_orders_by_name_asc(): void
    {
        $bruno = $this->makeUser(['nome' => 'Bruno', 'created' => '2026-03-01 00:00:00']);
        $ana   = $this->makeUser(['nome' => 'Ana', 'created' => '2026-01-01 00:00:00']);

        $result = $this->repository->paginateWithFilters(['orderBy' => 'nome', 'order' => 'asc']);

        $this->assertSame(
            [$ana->id, $bruno->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_orders_by_name_desc_when_order_is_absent(): void
    {
        $ana   = $this->makeUser(['nome' => 'Ana', 'created' => '2026-03-01 00:00:00']);
        $bruno = $this->makeUser(['nome' => 'Bruno', 'created' => '2026-01-01 00:00:00']);

        $result = $this->repository->paginateWithFilters(['orderBy' => 'nome']);

        $this->assertSame(
            [$bruno->id, $ana->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_pagination_respects_per_page_and_current_page(): void
    {
        $users = collect(range(1, 5))
            ->map(fn (int $i) => $this->makeUser(['created' => sprintf('2026-01-%02d 00:00:00', $i)]));

        request()->merge(['page' => 2]);

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(5, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertSame(2, $result->currentPage());
        $this->assertSame(
            [$users[2]->id, $users[1]->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_second_call_with_same_filters_uses_cache(): void
    {
        $this->makeUser();

        $first = $this->repository->paginateWithFilters(['name' => 'Usuario']);
        $this->assertSame(1, $first->total());

        DB::table('usuarios')->insert([
            'nome'    => 'Usuario Fantasma',
            'login'   => 'fantasma',
            'status'  => 1,
            'created' => '2026-05-01 00:00:00',
        ]);

        $second = $this->repository->paginateWithFilters(['name' => 'Usuario']);

        $this->assertSame(1, $second->total());
    }

    public function test_creating_user_invalidates_cache_via_version(): void
    {
        $this->makeUser();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versionBefore = cache()->get('users_cache_version');
        $this->makeUser();
        $versionAfter = cache()->get('users_cache_version');

        $this->assertGreaterThan($versionBefore, $versionAfter);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_user_fills_all_fields(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        $user = $this->repository->createUser($this->makeDto(['password' => 'secret123']));

        $fresh = User::query()->find($user->id);

        $this->assertSame('Fulano de Tal', $fresh->nome);
        $this->assertSame('fulano', $fresh->login);
        $this->assertSame('fulano@example.com', $fresh->email);
        $this->assertSame('(11) 98888-7777', $fresh->celular);
        $this->assertSame('1', (string) $fresh->acessarSistemas);
        $this->assertTrue((bool) $fresh->status);
        $this->assertSame(2, (int) $fresh->grupo_id);
        $this->assertSame('2026-06-15 12:00:00', $fresh->created);
    }

    public function test_create_user_with_password_generates_md5_hash_with_salt(): void
    {
        $user = $this->repository->createUser($this->makeDto(['password' => 'secret123']));

        $this->assertSame(
            md5('Fulano de Tal' . 'salt-teste' . 'secret123'),
            $user->fresh()->senha
        );
    }

    public function test_create_user_without_password_leaves_password_null(): void
    {
        $user = $this->repository->createUser($this->makeDto());

        $this->assertNull($user->fresh()->senha);
    }

    public function test_update_user_updates_fields_without_changing_created(): void
    {
        $user = $this->makeUser(['created' => '2026-01-01 00:00:00']);

        Carbon::setTestNow('2026-06-15 12:00:00');

        $this->repository->updateUser($user, $this->makeDto([
            'name'   => 'Nome Atualizado',
            'status' => '0',
        ]));

        $fresh = User::query()->find($user->id);

        $this->assertSame('Nome Atualizado', $fresh->nome);
        $this->assertFalse((bool) $fresh->status);
        $this->assertSame('2026-01-01 00:00:00', $fresh->created);
    }

    public function test_update_user_without_password_does_not_change_password(): void
    {
        $user        = $this->makeUser();
        $user->senha = 'hash-original';
        $user->save();

        $this->repository->updateUser($user, $this->makeDto());

        $this->assertSame('hash-original', $user->fresh()->senha);
    }

    public function test_update_user_with_password_generates_new_hash_with_new_name(): void
    {
        $user = $this->makeUser();

        $this->repository->updateUser($user, $this->makeDto([
            'name'     => 'Novo Nome',
            'password' => 'novaSenha',
        ]));

        $this->assertSame(
            md5('Novo Nome' . 'salt-teste' . 'novaSenha'),
            $user->fresh()->senha
        );
    }
}
