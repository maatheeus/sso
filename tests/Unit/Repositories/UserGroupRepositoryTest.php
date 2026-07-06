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

    public function test_all_returns_only_active_groups_ordered_by_name(): void
    {
        $this->makeGroup(['nome' => 'Zeta', 'status' => 1]);
        $this->makeGroup(['nome' => 'Alfa', 'status' => 1]);
        $this->makeGroup(['nome' => 'Inativo', 'status' => 0]);

        $result = $this->repository->all();

        $this->assertCount(2, $result);
        $this->assertSame(['Alfa', 'Zeta'], $result->pluck('nome')->all());
    }

    public function test_all_returns_hydrated_user_group_models(): void
    {
        $group = $this->makeGroup(['nome' => 'Support', 'descricao' => 'Support team']);

        $result = $this->repository->all();

        $this->assertInstanceOf(UserGroup::class, $result->first());
        $this->assertSame($group->id, $result->first()->id);
        $this->assertSame('Support', $result->first()->nome);
        $this->assertSame('Support team', $result->first()->descricao);
    }

    public function test_all_returns_empty_collection_without_active_groups(): void
    {
        $this->makeGroup(['status' => 0]);

        $this->assertCount(0, $this->repository->all());
    }

    public function test_second_call_uses_cache(): void
    {
        $this->makeGroup();

        $this->assertCount(1, $this->repository->all());

        DB::table('grupo_usuarios')->insert([
            'nome'   => 'Fantasma',
            'status' => 1,
        ]);

        $this->assertCount(1, $this->repository->all());
        $this->assertTrue(cache()->has('user_groups_all'));
    }

    public function test_creating_group_via_model_clears_the_cache(): void
    {
        $this->makeGroup(['nome' => 'Original']);

        $this->assertCount(1, $this->repository->all());

        $this->makeGroup(['nome' => 'New Group']);

        $this->assertFalse(cache()->has('user_groups_all'));

        $result = $this->repository->all();

        $this->assertCount(2, $result);
        $this->assertContains('New Group', $result->pluck('nome')->all());
    }
}
