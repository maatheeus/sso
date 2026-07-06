<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Faqs;

use App\Actions\Faqs\CreateFaqAction;
use App\Models\Faq;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class CreateFaqActionTest extends TestCase
{
    use CreatesDomainTables;

    private CreateFaqAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(CreateFaqAction::class);
    }

    public function test_handle_creates_faq_with_all_fields(): void
    {
        $faq = $this->action->handle([
            'question' => 'How to reset the password?',
            'answer'   => 'Go to the settings menu.',
            'tag'      => 'password',
            'status'   => '1',
            'user_id'  => '42',
        ]);

        $this->assertInstanceOf(Faq::class, $faq);
        $this->assertTrue($faq->exists);

        $fresh = Faq::query()->findOrFail($faq->id);

        $this->assertSame('How to reset the password?', $fresh->pergunta);
        $this->assertSame('Go to the settings menu.', $fresh->resposta);
        $this->assertSame('password', $fresh->tag);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(42, (int) $fresh->usuario_id);
        $this->assertNotNull($fresh->created);
    }

    public function test_handle_without_user_and_without_authentication_leaves_user_null(): void
    {
        $faq = $this->action->handle([
            'question' => 'Minimal question?',
            'status'   => '0',
        ]);

        $fresh = Faq::query()->findOrFail($faq->id);

        $this->assertSame('Minimal question?', $fresh->pergunta);
        $this->assertNull($fresh->resposta);
        $this->assertNull($fresh->tag);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertNull($fresh->usuario_id);
    }
}
