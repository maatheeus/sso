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

    public function test_handle_atualiza_os_dados_da_faq(): void
    {
        $faq = $this->createFaq();

        $result = $this->action->handle($faq, [
            'question' => 'Pergunta atualizada?',
            'answer'   => 'Resposta atualizada.',
            'tag'      => 'atualizada',
            'status'   => '0',
            'user_id'  => '99',
        ]);

        $this->assertSame($faq->id, $result->id);

        $fresh = Faq::query()->findOrFail($faq->id);

        $this->assertSame('Pergunta atualizada?', $fresh->pergunta);
        $this->assertSame('Resposta atualizada.', $fresh->resposta);
        $this->assertSame('atualizada', $fresh->tag);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame(99, (int) $fresh->usuario_id);
    }

    public function test_handle_nao_altera_a_data_de_criacao(): void
    {
        $faq             = $this->createFaq();
        $createdOriginal = $faq->created;

        $this->action->handle($faq, [
            'question' => 'Pergunta atualizada?',
            'status'   => '1',
        ]);

        $fresh = Faq::query()->findOrFail($faq->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    private function createFaq(): Faq
    {
        $faq             = new Faq();
        $faq->pergunta   = 'Pergunta original?';
        $faq->resposta   = 'Resposta original.';
        $faq->tag        = 'original';
        $faq->status     = 1;
        $faq->usuario_id = 42;
        $faq->created    = '2020-01-01 00:00:00';

        $faq->save();

        return $faq;
    }
}
