<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Data\Dto\InformativeDTO;
use App\Models\Informative;
use App\Repositories\InformativeRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class InformativeRepositoryTest extends TestCase
{
    use CreatesDomainTables;

    private InformativeRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->repository = app(InformativeRepository::class);
    }

    private function makeInformative(array $overrides = []): Informative
    {
        static $sequence = 0;
        $sequence++;

        return Informative::create(array_merge([
            'nivel'   => 'produto',
            'titulo'  => 'Informativo ' . $sequence,
            'texto'   => 'Texto ' . $sequence,
            'status'  => 1,
            'created' => sprintf('2026-01-%02d 00:00:00', min($sequence, 28)),
        ], $overrides));
    }

    private function makeDto(array $overrides = []): InformativeDTO
    {
        return InformativeDTO::fromArray(array_merge([
            'level'               => 'produto',
            'title'               => 'Novo Informativo',
            'text'                => 'Conteudo do informativo.',
            'status'              => '1',
            'informative_type_id' => '3',
            'flex_table_id'       => '4',
            'product_id'          => '5',
            'client_company_id'   => '6',
            'start_date'          => '2026-07-01',
            'end_date'            => '2026-07-31',
            'periodicity_days'    => '15',
        ], $overrides));
    }

    public function test_paginate_without_filters_orders_by_created_desc(): void
    {
        $old    = $this->makeInformative(['created' => '2026-01-01 00:00:00']);
        $recent = $this->makeInformative(['created' => '2026-03-01 00:00:00']);

        $result = $this->repository->paginateWithFilters();

        $this->assertSame(2, $result->total());
        $this->assertSame(10, $result->perPage());
        $this->assertSame(
            [$recent->id, $old->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_filters_by_title_using_like(): void
    {
        $target = $this->makeInformative(['titulo' => 'Manutencao programada']);
        $this->makeInformative(['titulo' => 'Nova funcionalidade']);

        $result = $this->repository->paginateWithFilters(['title' => 'Manutencao']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_level(): void
    {
        $target = $this->makeInformative(['nivel' => 'cliente']);
        $this->makeInformative(['nivel' => 'produto']);

        $result = $this->repository->paginateWithFilters(['level' => 'cliente']);

        $this->assertSame(1, $result->total());
        $this->assertSame($target->id, $result->getCollection()->first()->id);
    }

    public function test_filters_by_active_and_inactive_status(): void
    {
        $active   = $this->makeInformative(['status' => 1]);
        $inactive = $this->makeInformative(['status' => 0]);

        $activeResult = $this->repository->paginateWithFilters(['status' => 'ativo']);
        $this->assertSame([$active->id], $activeResult->getCollection()->pluck('id')->all());

        $inactiveResult = $this->repository->paginateWithFilters(['status' => 'inativo']);
        $this->assertSame([$inactive->id], $inactiveResult->getCollection()->pluck('id')->all());
    }

    public function test_orders_by_title_asc_and_desc(): void
    {
        $b = $this->makeInformative(['titulo' => 'B titulo', 'created' => '2026-01-01 00:00:00']);
        $a = $this->makeInformative(['titulo' => 'A titulo', 'created' => '2026-02-01 00:00:00']);

        $asc = $this->repository->paginateWithFilters(['orderBy' => 'titulo', 'order' => 'asc']);
        $this->assertSame([$a->id, $b->id], $asc->getCollection()->pluck('id')->all());

        $desc = $this->repository->paginateWithFilters(['orderBy' => 'titulo']);
        $this->assertSame([$b->id, $a->id], $desc->getCollection()->pluck('id')->all());
    }

    public function test_pagination_respects_per_page(): void
    {
        collect(range(1, 3))->each(fn () => $this->makeInformative());

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(3, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertCount(2, $result->getCollection());
    }

    public function test_items_load_relations(): void
    {
        DB::table('empresas_clientes')->insert(['id' => 6, 'nome_fantasia' => 'Empresa']);
        DB::table('produtos')->insert(['id' => 5, 'nome' => 'Produto Y']);
        DB::table('tabelas_flex')->insert(['id' => 4, 'nome' => 'Flex', 'descricao' => 'Tabela flex']);
        DB::table('tipo_informativo')->insert(['id' => 3, 'descricao' => 'Aviso', 'sigla' => 'AV', 'status' => 1]);

        $this->makeInformative([
            'empresas_clientes_id' => 6,
            'produtos_id'          => 5,
            'tabelas_flex_id'      => 4,
            'tipo_informativo_id'  => 3,
        ]);

        $item = $this->repository->paginateWithFilters()->getCollection()->first();

        $this->assertTrue($item->relationLoaded('companyClient'));
        $this->assertTrue($item->relationLoaded('flexTable'));
        $this->assertTrue($item->relationLoaded('informativeType'));
        $this->assertTrue($item->relationLoaded('product'));
        $this->assertSame('Aviso', $item->informativeType->descricao);
        $this->assertSame('Produto Y', $item->product->nome);
    }

    public function test_second_call_with_same_filters_uses_cache(): void
    {
        $this->makeInformative();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        DB::table('informativos')->insert([
            'titulo'  => 'Fantasma',
            'status'  => 1,
            'created' => '2026-05-01 00:00:00',
        ]);

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());
    }

    public function test_creating_informative_invalidates_cache_via_version(): void
    {
        $this->makeInformative();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versionBefore = cache()->get('informatives_cache_version');
        $this->makeInformative();
        $versionAfter = cache()->get('informatives_cache_version');

        $this->assertGreaterThan($versionBefore, $versionAfter);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_informative_fills_all_fields(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        $informative = $this->repository->createInformative($this->makeDto());

        $fresh = Informative::query()->find($informative->id);

        $this->assertSame('produto', $fresh->nivel);
        $this->assertSame('Novo Informativo', $fresh->titulo);
        $this->assertSame('Conteudo do informativo.', $fresh->texto);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(3, (int) $fresh->tipo_informativo_id);
        $this->assertSame(4, (int) $fresh->tabelas_flex_id);
        $this->assertSame(5, (int) $fresh->produtos_id);
        $this->assertSame(6, (int) $fresh->empresas_clientes_id);
        $this->assertSame('2026-07-01', $fresh->data_inicio);
        $this->assertSame('2026-07-31', $fresh->data_fim);
        $this->assertSame(15, (int) $fresh->periodicidade_dias);
        $this->assertSame('2026-06-15 12:00:00', $fresh->created);
    }

    public function test_update_informative_updates_fields_without_changing_created(): void
    {
        $informative = $this->makeInformative(['created' => '2026-01-01 00:00:00']);

        Carbon::setTestNow('2026-06-15 12:00:00');

        $this->repository->updateInformative($informative, $this->makeDto([
            'title'  => 'Titulo Editado',
            'status' => '0',
        ]));

        $fresh = Informative::query()->find($informative->id);

        $this->assertSame('Titulo Editado', $fresh->titulo);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame('2026-01-01 00:00:00', $fresh->created);
    }
}
