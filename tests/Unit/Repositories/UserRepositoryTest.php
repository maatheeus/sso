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

    public function test_pagina_sem_filtros_ordena_por_created_desc(): void
    {
        $antigo  = $this->makeUser(['created' => '2026-01-01 00:00:00']);
        $recente = $this->makeUser(['created' => '2026-03-01 00:00:00']);
        $mediano = $this->makeUser(['created' => '2026-02-01 00:00:00']);

        $result = $this->repository->paginateWithFilters();

        $this->assertSame(3, $result->total());
        $this->assertSame(10, $result->perPage());
        $this->assertSame(1, $result->currentPage());
        $this->assertSame(
            [$recente->id, $mediano->id, $antigo->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_ordena_por_created_asc(): void
    {
        $antigo  = $this->makeUser(['created' => '2026-01-01 00:00:00']);
        $recente = $this->makeUser(['created' => '2026-03-01 00:00:00']);

        $result = $this->repository->paginateWithFilters(['order' => 'asc']);

        $this->assertSame(
            [$antigo->id, $recente->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_filtra_por_nome_com_like(): void
    {
        $maria = $this->makeUser(['nome' => 'Maria da Silva']);
        $this->makeUser(['nome' => 'Joao Souza']);

        $result = $this->repository->paginateWithFilters(['name' => 'aria']);

        $this->assertSame(1, $result->total());
        $this->assertSame($maria->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_status_ativo(): void
    {
        $ativo = $this->makeUser(['status' => true]);
        $this->makeUser(['status' => false]);

        $result = $this->repository->paginateWithFilters(['status' => 'ativo']);

        $this->assertSame(1, $result->total());
        $this->assertSame($ativo->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_status_inativo(): void
    {
        $this->makeUser(['status' => true]);
        $inativo = $this->makeUser(['status' => false]);

        $result = $this->repository->paginateWithFilters(['status' => 'inativo']);

        $this->assertSame(1, $result->total());
        $this->assertSame($inativo->id, $result->getCollection()->first()->id);
    }

    public function test_status_desconhecido_nao_filtra(): void
    {
        $this->makeUser(['status' => true]);
        $this->makeUser(['status' => false]);

        $result = $this->repository->paginateWithFilters(['status' => 'todos']);

        $this->assertSame(2, $result->total());
    }

    public function test_ordena_por_nome_asc(): void
    {
        $bruno = $this->makeUser(['nome' => 'Bruno', 'created' => '2026-03-01 00:00:00']);
        $ana   = $this->makeUser(['nome' => 'Ana', 'created' => '2026-01-01 00:00:00']);

        $result = $this->repository->paginateWithFilters(['orderBy' => 'nome', 'order' => 'asc']);

        $this->assertSame(
            [$ana->id, $bruno->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_ordena_por_nome_desc_quando_order_ausente(): void
    {
        $ana   = $this->makeUser(['nome' => 'Ana', 'created' => '2026-03-01 00:00:00']);
        $bruno = $this->makeUser(['nome' => 'Bruno', 'created' => '2026-01-01 00:00:00']);

        $result = $this->repository->paginateWithFilters(['orderBy' => 'nome']);

        $this->assertSame(
            [$bruno->id, $ana->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_paginacao_respeita_per_page_e_pagina_atual(): void
    {
        $usuarios = collect(range(1, 5))
            ->map(fn (int $i) => $this->makeUser(['created' => sprintf('2026-01-%02d 00:00:00', $i)]));

        request()->merge(['page' => 2]);

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(5, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertSame(2, $result->currentPage());
        $this->assertSame(
            [$usuarios[2]->id, $usuarios[1]->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_segunda_chamada_com_mesmos_filtros_usa_cache(): void
    {
        $this->makeUser();

        $primeira = $this->repository->paginateWithFilters(['name' => 'Usuario']);
        $this->assertSame(1, $primeira->total());

        // Insert direto via query builder não dispara eventos nem invalida o cache
        DB::table('usuarios')->insert([
            'nome'    => 'Usuario Fantasma',
            'login'   => 'fantasma',
            'status'  => 1,
            'created' => '2026-05-01 00:00:00',
        ]);

        $segunda = $this->repository->paginateWithFilters(['name' => 'Usuario']);

        $this->assertSame(1, $segunda->total());
    }

    public function test_criar_usuario_invalida_o_cache_via_versao(): void
    {
        $this->makeUser();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versaoAntes = cache()->get('users_cache_version');
        $this->makeUser();
        $versaoDepois = cache()->get('users_cache_version');

        $this->assertGreaterThan($versaoAntes, $versaoDepois);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_user_preenche_todos_os_campos(): void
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

    public function test_create_user_com_senha_gera_hash_md5_com_salt(): void
    {
        $user = $this->repository->createUser($this->makeDto(['password' => 'secret123']));

        $this->assertSame(
            md5('Fulano de Tal' . 'salt-teste' . 'secret123'),
            $user->fresh()->senha
        );
    }

    public function test_create_user_sem_senha_deixa_senha_nula(): void
    {
        $user = $this->repository->createUser($this->makeDto());

        $this->assertNull($user->fresh()->senha);
    }

    public function test_update_user_atualiza_campos_sem_alterar_created(): void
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

    public function test_update_user_sem_senha_nao_altera_senha(): void
    {
        $user        = $this->makeUser();
        $user->senha = 'hash-original';
        $user->save();

        $this->repository->updateUser($user, $this->makeDto());

        $this->assertSame('hash-original', $user->fresh()->senha);
    }

    public function test_update_user_com_senha_gera_novo_hash_com_nome_novo(): void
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
