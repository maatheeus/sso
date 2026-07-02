<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Models\UserGroup;
use App\Repositories\UserGroupRepository;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class UserGroupRepositoryTest extends TestCase
{
    use CreatesLegacyTables;

    private UserGroupRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        $this->repository = app(UserGroupRepository::class);
    }

    private function makeGroup(array $overrides = []): UserGroup
    {
        static $sequence = 0;
        $sequence++;

        return UserGroup::create(array_merge([
            'tipo'      => 1,
            'nome'      => 'Grupo ' . $sequence,
            'descricao' => 'Descricao ' . $sequence,
            'status'    => 1,
            'created'   => '2026-01-01 00:00:00',
        ], $overrides));
    }

    public function test_all_retorna_apenas_grupos_ativos_ordenados_por_nome(): void
    {
        $this->makeGroup(['nome' => 'Zeta', 'status' => 1]);
        $this->makeGroup(['nome' => 'Alfa', 'status' => 1]);
        $this->makeGroup(['nome' => 'Inativo', 'status' => 0]);

        $result = $this->repository->all();

        $this->assertCount(2, $result);
        $this->assertSame(['Alfa', 'Zeta'], $result->pluck('nome')->all());
    }

    public function test_all_retorna_modelos_hidratados_de_user_group(): void
    {
        $grupo = $this->makeGroup(['nome' => 'Suporte', 'descricao' => 'Equipe de suporte']);

        $result = $this->repository->all();

        $this->assertInstanceOf(UserGroup::class, $result->first());
        $this->assertSame($grupo->id, $result->first()->id);
        $this->assertSame('Suporte', $result->first()->nome);
        $this->assertSame('Equipe de suporte', $result->first()->descricao);
    }

    public function test_all_retorna_colecao_vazia_sem_grupos_ativos(): void
    {
        $this->makeGroup(['status' => 0]);

        $this->assertCount(0, $this->repository->all());
    }

    public function test_segunda_chamada_usa_cache(): void
    {
        $this->makeGroup();

        $this->assertCount(1, $this->repository->all());

        // Insert direto via query builder não dispara eventos nem limpa o cache
        DB::table('grupo_usuarios')->insert([
            'nome'   => 'Fantasma',
            'status' => 1,
        ]);

        $this->assertCount(1, $this->repository->all());
        $this->assertTrue(cache()->has('user_groups_all'));
    }

    public function test_criar_grupo_via_model_limpa_o_cache(): void
    {
        $this->makeGroup(['nome' => 'Original']);

        $this->assertCount(1, $this->repository->all());

        $this->makeGroup(['nome' => 'Novo Grupo']);

        $this->assertFalse(cache()->has('user_groups_all'));

        $result = $this->repository->all();

        $this->assertCount(2, $result);
        $this->assertContains('Novo Grupo', $result->pluck('nome')->all());
    }
}
