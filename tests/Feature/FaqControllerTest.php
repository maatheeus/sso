<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\Faq;
use Illuminate\Pagination\LengthAwarePaginator;

final class FaqControllerTest extends FeatureTestCase
{
    private const PERMISSIONS = ['faqs.view', 'faqs.create', 'faqs.update', 'faqs.delete'];

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('faqs.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_receives_403_on_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('faqs.index'))->assertForbidden();
    }

    public function test_index_lists_faqs(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq(['pergunta' => 'How to reset the password?']);

        $this->get(route('faqs.index'))
            ->assertOk()
            ->assertViewIs('faqs.index')
            ->assertViewHas('faqs', fn (LengthAwarePaginator $faqs) => $faqs->pluck('id')->contains($faq->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_filters_by_question_tag_and_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createFaq(['pergunta' => 'How to issue an invoice?', 'tag' => 'finance', 'status' => 1]);
        $this->createFaq(['pergunta' => 'How to issue a receipt?', 'tag' => 'tax', 'status' => 1]);
        $this->createFaq(['pergunta' => 'How to issue an old invoice?', 'tag' => 'finance', 'status' => 0]);

        $this->get(route('faqs.index', ['question' => 'invoice', 'tag' => 'finance', 'status' => 'ativo']))
            ->assertOk()
            ->assertViewHas('faqs', function (LengthAwarePaginator $faqs) {
                return $faqs->count() === 1 && $faqs->first()->pergunta === 'How to issue an invoice?';
            })
            ->assertViewHas('question', 'invoice')
            ->assertViewHas('tag', 'finance');
    }

    public function test_index_orders_by_question(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createFaq(['pergunta' => 'Zebra?']);
        $this->createFaq(['pergunta' => 'Bee?']);

        $this->get(route('faqs.index', ['orderBy' => 'pergunta', 'order' => 'asc']))
            ->assertOk()
            ->assertViewHas('faqs', fn (LengthAwarePaginator $faqs) => $faqs->first()->pergunta === 'Bee?');
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('faqs.index'))
            ->get(route('faqs.index', ['status' => 'x', 'orderBy' => 'y', 'order' => 'z']))
            ->assertRedirect(route('faqs.index'))
            ->assertSessionHasErrors(['status', 'orderBy', 'order']);
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('faqs.create'))
            ->assertOk()
            ->assertViewIs('faqs.create');
    }

    public function test_create_is_denied_without_create_permission(): void
    {
        $this->actingAsUserWithPermissions(['faqs.view']);

        $this->get(route('faqs.create'))->assertForbidden();
    }

    public function test_store_creates_faq_assigning_logged_in_user(): void
    {
        $me = $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $response = $this->post(route('faqs.store'), [
            'question' => 'How does SSO work?',
            'answer'   => 'Centralized authentication.',
            'tag'      => 'access',
            'status'   => '1',
        ]);

        $response->assertRedirect(route('faqs.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('faq', [
            'pergunta'   => 'How does SSO work?',
            'resposta'   => 'Centralized authentication.',
            'tag'        => 'access',
            'status'     => 1,
            'usuario_id' => $me->id,
        ]);
    }

    public function test_store_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('faqs.create'))
            ->post(route('faqs.store'), ['user_id' => 0])
            ->assertRedirect(route('faqs.create'))
            ->assertSessionHasErrors(['question', 'status', 'user_id']);

        $this->assertDatabaseCount('faq', 0);
    }

    public function test_show_displays_faq(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $this->get(route('faqs.show', $faq))
            ->assertOk()
            ->assertViewIs('faqs.show')
            ->assertViewHas('faq', fn (Faq $viewFaq) => $viewFaq->id === $faq->id);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $this->get(route('faqs.edit', $faq))
            ->assertOk()
            ->assertViewIs('faqs.edit')
            ->assertViewHas('faq');
    }

    public function test_update_changes_faq(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $response = $this->put(route('faqs.update', $faq), [
            'question' => 'Updated question?',
            'answer'   => 'Updated answer.',
            'tag'      => 'updated',
            'status'   => '0',
        ]);

        $response->assertRedirect(route('faqs.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('faq', [
            'id'       => $faq->id,
            'pergunta' => 'Updated question?',
            'status'   => 0,
        ]);
    }

    public function test_update_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $this->from(route('faqs.edit', $faq))
            ->put(route('faqs.update', $faq), ['question' => '', 'status' => 'maybe'])
            ->assertRedirect(route('faqs.edit', $faq))
            ->assertSessionHasErrors(['question', 'status']);
    }

    public function test_update_is_denied_without_edit_permission(): void
    {
        $this->actingAsUserWithPermissions(['faqs.view']);
        $faq = $this->createFaq();

        $this->put(route('faqs.update', $faq), [
            'question' => 'Attempt?',
            'status'   => '1',
        ])->assertForbidden();
    }

    public function test_destroy_removes_faq(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $faq = $this->createFaq();

        $this->delete(route('faqs.destroy', $faq))
            ->assertRedirect(route('faqs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('faq', ['id' => $faq->id]);
    }

    public function test_destroy_is_denied_without_delete_permission(): void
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
            'pergunta' => 'Question ' . $sequence . '?',
            'resposta' => 'Answer ' . $sequence,
            'tag'      => 'general',
            'status'   => 1,
            'created'  => now(),
        ], $overrides));
    }
}
