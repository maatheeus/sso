<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Faqs;

use App\Actions\Faqs\UpdateFaqAction;
use App\Models\Faq;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class UpdateFaqActionTest extends TestCase
{
    use CreatesDomainTables;

    private UpdateFaqAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(UpdateFaqAction::class);
    }

    public function test_handle_updates_faq_data(): void
    {
        $faq = $this->createFaq();

        $result = $this->action->handle($faq, [
            'question' => 'Updated question?',
            'answer'   => 'Updated answer.',
            'tag'      => 'updated',
            'status'   => '0',
            'user_id'  => '99',
        ]);

        $this->assertSame($faq->id, $result->id);

        $fresh = Faq::query()->findOrFail($faq->id);

        $this->assertSame('Updated question?', $fresh->pergunta);
        $this->assertSame('Updated answer.', $fresh->resposta);
        $this->assertSame('updated', $fresh->tag);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame(99, (int) $fresh->usuario_id);
    }

    public function test_handle_does_not_change_creation_date(): void
    {
        $faq             = $this->createFaq();
        $createdOriginal = $faq->created;

        $this->action->handle($faq, [
            'question' => 'Updated question?',
            'status'   => '1',
        ]);

        $fresh = Faq::query()->findOrFail($faq->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    private function createFaq(): Faq
    {
        $faq             = new Faq();
        $faq->pergunta   = 'Original question?';
        $faq->resposta   = 'Original answer.';
        $faq->tag        = 'original';
        $faq->status     = 1;
        $faq->usuario_id = 42;
        $faq->created    = '2020-01-01 00:00:00';

        $faq->save();

        return $faq;
    }
}
