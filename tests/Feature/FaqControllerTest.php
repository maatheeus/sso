<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\Faq;
use Illuminate\Pagination\LengthAwarePaginator;

final class FaqControllerTest extends FeatureTestCase
{
    private const PERMISSIONS = ['faqs.view', 'faqs.create', 'faqs.update', 'faqs.delete'];

    public function test_visitante_e_redirecionado_para_login(): void
    {
        $this->get(route('faqs.index'))->assertRedirect(route('login'));
    }

    public function test_usuario_sem_permissao_recebe_403_no_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('faqs.index'))->assertForbidden();
    }

    public function test_index_lista_faqs(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq(['pergunta' => 'Como redefinir a senha?']);

        $this->get(route('faqs.index'))
            ->assertOk()
            ->assertViewIs('faqs.index')
            ->assertViewHas('faqs', fn (LengthAwarePaginator $faqs) => $faqs->pluck('id')->contains($faq->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_filtra_por_pergunta_tag_e_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createFaq(['pergunta' => 'Como emitir boleto?', 'tag' => 'financeiro', 'status' => 1]);
        $this->createFaq(['pergunta' => 'Como emitir nota?', 'tag' => 'fiscal', 'status' => 1]);
        $this->createFaq(['pergunta' => 'Como emitir boleto antigo?', 'tag' => 'financeiro', 'status' => 0]);

        $this->get(route('faqs.index', ['question' => 'boleto', 'tag' => 'financeiro', 'status' => 'ativo']))
            ->assertOk()
            ->assertViewHas('faqs', function (LengthAwarePaginator $faqs) {
                return $faqs->count() === 1 && $faqs->first()->pergunta === 'Como emitir boleto?';
            })
            ->assertViewHas('question', 'boleto')
            ->assertViewHas('tag', 'financeiro');
    }

    public function test_index_ordena_por_pergunta(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createFaq(['pergunta' => 'Zebra?']);
        $this->createFaq(['pergunta' => 'Abelha?']);

        $this->get(route('faqs.index', ['orderBy' => 'pergunta', 'order' => 'asc']))
            ->assertOk()
            ->assertViewHas('faqs', fn (LengthAwarePaginator $faqs) => $faqs->first()->pergunta === 'Abelha?');
    }

    public function test_index_rejeita_filtros_invalidos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('faqs.index'))
            ->get(route('faqs.index', ['status' => 'x', 'orderBy' => 'y', 'order' => 'z']))
            ->assertRedirect(route('faqs.index'))
            ->assertSessionHasErrors(['status', 'orderBy', 'order']);
    }

    public function test_create_exibe_formulario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('faqs.create'))
            ->assertOk()
            ->assertViewIs('faqs.create');
    }

    public function test_create_e_negado_sem_permissao_de_criacao(): void
    {
        $this->actingAsUserWithPermissions(['faqs.view']);

        $this->get(route('faqs.create'))->assertForbidden();
    }

    public function test_store_cria_faq_atribuindo_usuario_logado(): void
    {
        $me = $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $response = $this->post(route('faqs.store'), [
            'question' => 'Como funciona o SSO?',
            'answer'   => 'Autenticação centralizada.',
            'tag'      => 'acesso',
            'status'   => '1',
        ]);

        $response->assertRedirect(route('faqs.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('faq', [
            'pergunta'   => 'Como funciona o SSO?',
            'resposta'   => 'Autenticação centralizada.',
            'tag'        => 'acesso',
            'status'     => 1,
            'usuario_id' => $me->id,
        ]);
    }

    public function test_store_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('faqs.create'))
            ->post(route('faqs.store'), ['user_id' => 0])
            ->assertRedirect(route('faqs.create'))
            ->assertSessionHasErrors(['question', 'status', 'user_id']);

        $this->assertDatabaseCount('faq', 0);
    }

    public function test_show_exibe_faq(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $this->get(route('faqs.show', $faq))
            ->assertOk()
            ->assertViewIs('faqs.show')
            ->assertViewHas('faq', fn (Faq $viewFaq) => $viewFaq->id === $faq->id);
    }

    public function test_edit_exibe_formulario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $this->get(route('faqs.edit', $faq))
            ->assertOk()
            ->assertViewIs('faqs.edit')
            ->assertViewHas('faq');
    }

    public function test_update_altera_faq(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $response = $this->put(route('faqs.update', $faq), [
            'question' => 'Pergunta atualizada?',
            'answer'   => 'Resposta atualizada.',
            'tag'      => 'atualizada',
            'status'   => '0',
        ]);

        $response->assertRedirect(route('faqs.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('faq', [
            'id'       => $faq->id,
            'pergunta' => 'Pergunta atualizada?',
            'status'   => 0,
        ]);
    }

    public function test_update_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $this->from(route('faqs.edit', $faq))
            ->put(route('faqs.update', $faq), ['question' => '', 'status' => 'talvez'])
            ->assertRedirect(route('faqs.edit', $faq))
            ->assertSessionHasErrors(['question', 'status']);
    }

    public function test_update_e_negado_sem_permissao_de_edicao(): void
    {
        $this->actingAsUserWithPermissions(['faqs.view']);
        $faq = $this->createFaq();

        $this->put(route('faqs.update', $faq), [
            'question' => 'Tentativa?',
            'status'   => '1',
        ])->assertForbidden();
    }

    public function test_destroy_remove_faq(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $this->delete(route('faqs.destroy', $faq))
            ->assertRedirect(route('faqs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('faq', ['id' => $faq->id]);
    }

    public function test_destroy_e_negado_sem_permissao_de_exclusao(): void
    {
        $this->actingAsUserWithPermissions(['faqs.view']);
        $faq = $this->createFaq();

        $this->delete(route('faqs.destroy', $faq))->assertForbidden();

        $this->assertDatabaseHas('faq', ['id' => $faq->id]);
    }

    private function createFaq(array $overrides = []): Faq
    {
        $sequence = ++self::$sequence;

        return Faq::create(array_merge([
            'pergunta' => 'Pergunta ' . $sequence . '?',
            'resposta' => 'Resposta ' . $sequence,
            'tag'      => 'geral',
            'status'   => 1,
            'created'  => now(),
        ], $overrides));
    }
}
