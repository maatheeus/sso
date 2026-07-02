<?php

declare(strict_types = 1);

namespace Tests\Unit\Repositories;

use App\Data\Dto\FaqDTO;
use App\Models\Faq;
use App\Models\User;
use App\Repositories\FaqRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesDomainTables;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class FaqRepositoryTest extends TestCase
{
    use CreatesDomainTables;
    use CreatesLegacyTables;

    private FaqRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();
        $this->createLegacyTables();

        $this->repository = app(FaqRepository::class);
    }

    private function makeFaq(array $overrides = []): Faq
    {
        static $sequence = 0;
        $sequence++;

        return Faq::create(array_merge([
            'pergunta' => 'Pergunta ' . $sequence,
            'resposta' => 'Resposta ' . $sequence,
            'tag'      => 'tag' . $sequence,
            'status'   => 1,
            'created'  => sprintf('2026-01-%02d 00:00:00', min($sequence, 28)),
        ], $overrides));
    }

    private function makeDto(array $overrides = []): FaqDTO
    {
        return FaqDTO::fromArray(array_merge([
            'question' => 'Como emitir boleto?',
            'answer'   => 'Acesse o menu financeiro.',
            'tag'      => 'financeiro',
            'status'   => '1',
        ], $overrides));
    }

    public function test_pagina_sem_filtros_ordena_por_created_desc(): void
    {
        $antiga  = $this->makeFaq(['created' => '2026-01-01 00:00:00']);
        $recente = $this->makeFaq(['created' => '2026-03-01 00:00:00']);

        $result = $this->repository->paginateWithFilters();

        $this->assertSame(2, $result->total());
        $this->assertSame(10, $result->perPage());
        $this->assertSame(
            [$recente->id, $antiga->id],
            $result->getCollection()->pluck('id')->all()
        );
    }

    public function test_filtra_por_pergunta_com_like(): void
    {
        $alvo = $this->makeFaq(['pergunta' => 'Como emitir boleto?']);
        $this->makeFaq(['pergunta' => 'Como alterar senha?']);

        $result = $this->repository->paginateWithFilters(['question' => 'boleto']);

        $this->assertSame(1, $result->total());
        $this->assertSame($alvo->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_tag_com_like(): void
    {
        $alvo = $this->makeFaq(['tag' => 'financeiro']);
        $this->makeFaq(['tag' => 'cadastro']);

        $result = $this->repository->paginateWithFilters(['tag' => 'financ']);

        $this->assertSame(1, $result->total());
        $this->assertSame($alvo->id, $result->getCollection()->first()->id);
    }

    public function test_filtra_por_status_ativo_e_inativo(): void
    {
        $ativa   = $this->makeFaq(['status' => 1]);
        $inativa = $this->makeFaq(['status' => 0]);

        $ativos = $this->repository->paginateWithFilters(['status' => 'ativo']);
        $this->assertSame([$ativa->id], $ativos->getCollection()->pluck('id')->all());

        $inativos = $this->repository->paginateWithFilters(['status' => 'inativo']);
        $this->assertSame([$inativa->id], $inativos->getCollection()->pluck('id')->all());
    }

    public function test_ordena_por_pergunta_asc_e_desc(): void
    {
        $b = $this->makeFaq(['pergunta' => 'B pergunta', 'created' => '2026-01-01 00:00:00']);
        $a = $this->makeFaq(['pergunta' => 'A pergunta', 'created' => '2026-02-01 00:00:00']);

        $asc = $this->repository->paginateWithFilters(['orderBy' => 'pergunta', 'order' => 'asc']);
        $this->assertSame([$a->id, $b->id], $asc->getCollection()->pluck('id')->all());

        $desc = $this->repository->paginateWithFilters(['orderBy' => 'pergunta']);
        $this->assertSame([$b->id, $a->id], $desc->getCollection()->pluck('id')->all());
    }

    public function test_paginacao_respeita_per_page(): void
    {
        collect(range(1, 3))->each(fn () => $this->makeFaq());

        $result = $this->repository->paginateWithFilters([], 2);

        $this->assertSame(3, $result->total());
        $this->assertSame(2, $result->perPage());
        $this->assertCount(2, $result->getCollection());
    }

    public function test_itens_carregam_relacao_de_usuario(): void
    {
        $user = User::create([
            'nome'    => 'Autor da FAQ',
            'login'   => 'autor',
            'email'   => 'autor@example.com',
            'status'  => true,
            'created' => '2026-01-01 00:00:00',
        ]);

        $this->makeFaq(['usuario_id' => $user->id]);

        $item = $this->repository->paginateWithFilters()->getCollection()->first();

        $this->assertTrue($item->relationLoaded('user'));
        $this->assertSame('Autor da FAQ', $item->user->nome);
    }

    public function test_segunda_chamada_com_mesmos_filtros_usa_cache(): void
    {
        $this->makeFaq();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        DB::table('faq')->insert([
            'pergunta' => 'Fantasma',
            'status'   => 1,
            'created'  => '2026-05-01 00:00:00',
        ]);

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());
    }

    public function test_criar_faq_invalida_o_cache_via_versao(): void
    {
        $this->makeFaq();

        $this->assertSame(1, $this->repository->paginateWithFilters()->total());

        $versaoAntes = cache()->get('faqs_cache_version');
        $this->makeFaq();
        $versaoDepois = cache()->get('faqs_cache_version');

        $this->assertGreaterThan($versaoAntes, $versaoDepois);
        $this->assertSame(2, $this->repository->paginateWithFilters()->total());
    }

    public function test_create_faq_preenche_campos_e_seta_created(): void
    {
        Carbon::setTestNow('2026-06-15 12:00:00');

        $faq = $this->repository->createFaq($this->makeDto(['user_id' => 33]));

        $fresh = Faq::query()->find($faq->id);

        $this->assertSame('Como emitir boleto?', $fresh->pergunta);
        $this->assertSame('Acesse o menu financeiro.', $fresh->resposta);
        $this->assertSame('financeiro', $fresh->tag);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(33, (int) $fresh->usuario_id);
        $this->assertSame('2026-06-15 12:00:00', $fresh->created);
    }

    public function test_create_faq_sem_user_id_usa_usuario_autenticado(): void
    {
        $user = User::create([
            'nome'    => 'Logado',
            'login'   => 'logado',
            'email'   => 'logado@example.com',
            'status'  => true,
            'created' => '2026-01-01 00:00:00',
        ]);

        $this->actingAs($user);

        $faq = $this->repository->createFaq($this->makeDto());

        $this->assertSame($user->id, (int) $faq->fresh()->usuario_id);
    }

    public function test_create_faq_sem_user_id_e_sem_autenticacao_deixa_nulo(): void
    {
        $faq = $this->repository->createFaq($this->makeDto());

        $this->assertNull($faq->fresh()->usuario_id);
    }

    public function test_update_faq_atualiza_campos_sem_alterar_created(): void
    {
        $faq = $this->makeFaq(['created' => '2026-01-01 00:00:00', 'usuario_id' => 5]);

        Carbon::setTestNow('2026-06-15 12:00:00');

        $this->repository->updateFaq($faq, $this->makeDto([
            'question' => 'Pergunta editada?',
            'answer'   => 'Resposta editada.',
            'tag'      => 'editada',
            'status'   => '0',
            'user_id'  => 5,
        ]));

        $fresh = Faq::query()->find($faq->id);

        $this->assertSame('Pergunta editada?', $fresh->pergunta);
        $this->assertSame('Resposta editada.', $fresh->resposta);
        $this->assertSame('editada', $fresh->tag);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame(5, (int) $fresh->usuario_id);
        $this->assertSame('2026-01-01 00:00:00', $fresh->created);
    }
}
