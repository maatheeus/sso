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

    public function test_pagina_sem_filtros_ordena_por_created_desc(): void
    {
        $antigo  = $this->makeType(['created' => '2026-01-01 00:00:00']);
        $recente = $this->makeType(['created' => '2026-03-01 00:00:00']);

        $result = $this->repository->paginateWithFilters();

        $this->assertSame(2, $result->total());
        $this->assertSame(10, $result->perPage());
        $this->assertSame(
            [$recente->id, $antigo->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_filtra_por_descricao_com_like(): void
    {
        $alvo = $this->makeType(['descricao' => 'Comunicado Urgente']);
        $this->makeType(['descricao' => 'Aviso Simples']);

        $result = $this->repository->paginateWithFilters(['description' => 'Urgente']);

        $this->assertSame(1, $result->total());
        $this->assertSame($alvo->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_sigla_com_like(): void
    {
        $alvo = $this->makeType(['sigla' => 'CU']);
        $this->makeType(['sigla' => 'AS']);

        $result = $this->repository->paginateWithFilters(['initials' => 'CU']);

        $this->assertSame(1, $result->total());
        $this->assertSame($alvo->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_status_ativo_e_inativo(): void
    {
        $ativo   = $this->makeType(['status' => 1]);
        $inativo = $this->makeType(['status' => 0]);

        $ativos = $this->repository->paginateWithFilters(['status' => 'ativo']);
        $this->assertSame([$ativo->id], $ativos->getCollection()->pluck('id')->all());

        $inativos = $this->repository->paginateWithFilters(['status' => 'inativo']);
        $this->assertSame([$inativo->id], $inativos->getCollection()->pluck('id')->all());
    }

    public function test_ordena_por_descricao_asc_e_desc(): void
    {
        $b = $this->makeType(['descricao' => 'B tipo', 'created' => '2026-01-01 00:00:00']);
        $a = $this->makeType(['descricao' => 'A tipo', 'created' => '2026-02-01 00:00:00']);

        $asc = $this->repository->paginateWithFilters(['orderBy' => 'descricao', 'order' => 'asc']);
        $this->assertSame([$a->id, $b->id], $asc->getCollection()->pluck('id')->all());

        $desc = $this->repository->paginateWithFilters(['orderBy' => 'descricao']);
        $this->assertSame([$b->id, $a->id], $desc->getCollection()->pluck('id')->all());
    }

    public function test_paginacao_respeita_per_page(): void
    {
        collect(range(1, 3))->each(fn () => $this->makeType());

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(3, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertCount(2, $result->getCollection());
    }

    public function test_segunda_chamada_com_mesmos_filtros_usa_cache(): void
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

    public function test_criar_tipo_invalida_o_cache_via_versao(): void
    {
        $this->makeType();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versaoAntes = cache()->get('informative_types_cache_version');
        $this->makeType();
        $versaoDepois = cache()->get('informative_types_cache_version');

        $this->assertGreaterThan($versaoAntes, $versaoDepois);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_informative_type_preenche_campos_e_seta_created(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        $type = $this->repository->createInformativeType($this->makeDto());

        $fresh = InformativeType::query()->find($type->id);

        $this->assertSame('Comunicado Geral', $fresh->descricao);
        $this->assertSame('CG', $fresh->sigla);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame('2026-06-15 12:00:00', $fresh->created);
    }

    public function test_create_informative_type_sem_sigla_deixa_nula(): void
    {
        $type = $this->repository->createInformativeType($this->makeDto(['initials' => null]));

        $this->assertNull($type->fresh()->sigla);
    }

    public function test_update_informative_type_atualiza_campos_sem_alterar_created(): void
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
