<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Data\Dto\InformativeTypeDTO;
use App\Models\InformativeType;
use App\Repositories\InformativeTypeRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class InformativeTypeRepositoryTest extends TestCase
{
    use CreatesDomainTables;

    private InformativeTypeRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->repository = app(InformativeTypeRepository::class);
    }

    private function makeType(array $overrides = []): InformativeType
    {
        static $sequence = 0;
        $sequence++;

        return InformativeType::create(array_merge([
            'descricao' => 'Tipo ' . $sequence,
            'sigla'     => 'T' . $sequence,
            'status'    => 1,
            'created'   => sprintf('2026-01-%02d 00:00:00', min($sequence, 28)),
        ], $overrides));
    }

    private function makeDto(array $overrides = []): InformativeTypeDTO
    {
        return InformativeTypeDTO::fromArray(array_merge([
            'description' => 'Comunicado Geral',
            'initials'    => 'CG',
            'status'      => '1',
        ], $overrides));
    }

    public function test_paginate_without_filters_orders_by_created_desc(): void
    {
        $old    = $this->makeType(['created' => '2026-01-01 00:00:00']);
        $recent = $this->makeType(['created' => '2026-03-01 00:00:00']);

        $result = $this->repository->paginateWithFilters();

        $this->assertSame(2, $result->total());
        $this->assertSame(10, $result->perPage());
        $this->assertSame(
            [$recent->id, $old->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_filters_by_description_using_like(): void
    {
        $target = $this->makeType(['descricao' => 'Comunicado Urgente']);
        $this->makeType(['descricao' => 'Aviso Simples']);

        $result = $this->repository->paginateWithFilters(['description' => 'Urgente']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_initials_using_like(): void
    {
        $target = $this->makeType(['sigla' => 'CU']);
        $this->makeType(['sigla' => 'AS']);

        $result = $this->repository->paginateWithFilters(['initials' => 'CU']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_active_and_inactive_status(): void
    {
        $active   = $this->makeType(['status' => 1]);
        $inactive = $this->makeType(['status' => 0]);

        $activeResult = $this->repository->paginateWithFilters(['status' => 'ativo']);
        $this->assertSame([$active->id], $activeResult->getCollection()->pluck('id')->all());

        $inactiveResult = $this->repository->paginateWithFilters(['status' => 'inativo']);
        $this->assertSame([$inactive->id], $inactiveResult->getCollection()->pluck('id')->all());
    }

    public function test_orders_by_description_asc_and_desc(): void
    {
        $b = $this->makeType(['descricao' => 'B tipo', 'created' => '2026-01-01 00:00:00']);
        $a = $this->makeType(['descricao' => 'A tipo', 'created' => '2026-02-01 00:00:00']);

        $asc = $this->repository->paginateWithFilters(['orderBy' => 'descricao', 'order' => 'asc']);
        $this->assertSame([$a->id, $b->id], $asc->getCollection()->pluck('id')->all());

        $desc = $this->repository->paginateWithFilters(['orderBy' => 'descricao']);
        $this->assertSame([$b->id, $a->id], $desc->getCollection()->pluck('id')->all());
    }

    public function test_pagination_respects_per_page(): void
    {
        collect(range(1, 3))->each(fn () => $this->makeType());

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(3, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertCount(2, $result->getCollection());
    }

    public function test_second_call_with_same_filters_uses_cache(): void
    {
        $this->makeType();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        DB::table('tipo_informativo')->insert([
            'descricao' => 'Fantasma',
            'status'    => 1,
            'created'   => '2026-05-01 00:00:00',
        ]);

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());
    }

    public function test_creating_type_invalidates_cache_via_version(): void
    {
        $this->makeType();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versionBefore = cache()->get('informative_types_cache_version');
        $this->makeType();
        $versionAfter = cache()->get('informative_types_cache_version');

        $this->assertGreaterThan($versionBefore, $versionAfter);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_informative_type_fills_fields_and_sets_created(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        $type = $this->repository->createInformativeType($this->makeDto());

        $fresh = InformativeType::query()->find($type->id);

        $this->assertSame('Comunicado Geral', $fresh->descricao);
        $this->assertSame('CG', $fresh->sigla);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame('2026-06-15 12:00:00', $fresh->created);
    }

    public function test_create_informative_type_without_initials_leaves_it_null(): void
    {
        $type = $this->repository->createInformativeType($this->makeDto(['initials' => null]));

        $this->assertNull($type->fresh()->sigla);
    }

    public function test_update_informative_type_updates_fields_without_changing_created(): void
    {
        $type = $this->makeType(['created' => '2026-01-01 00:00:00']);

        Carbon::setTestNow('2026-06-15 12:00:00');

        $this->repository->updateInformativeType($type, $this->makeDto([
            'description' => 'Descricao Editada',
            'initials'    => 'DE',
            'status'      => '0',
        ]));

        $fresh = InformativeType::query()->find($type->id);

        $this->assertSame('Descricao Editada', $fresh->descricao);
        $this->assertSame('DE', $fresh->sigla);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame('2026-01-01 00:00:00', $fresh->created);
    }
}
