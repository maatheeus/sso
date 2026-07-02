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

    public function test_handle_cria_faq_com_todos_os_campos(): void
    {
        $faq = $this->action->handle([
            'question' => 'Como redefinir a senha?',
            'answer'   => 'Acesse o menu de configurações.',
            'tag'      => 'senha',
            'status'   => '1',
            'user_id'  => '42',
        ]);

        $this->assertInstanceOf(Faq::class, $faq);
        $this->assertTrue($faq->exists);

        $fresh = Faq::query()->findOrFail($faq->id);

        $this->assertSame('Como redefinir a senha?', $fresh->pergunta);
        $this->assertSame('Acesse o menu de configurações.', $fresh->resposta);
        $this->assertSame('senha', $fresh->tag);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(42, (int) $fresh->usuario_id);
        $this->assertNotNull($fresh->created);
    }

    public function test_handle_sem_usuario_e_sem_autenticacao_deixa_usuario_nulo(): void
    {
        $faq = $this->action->handle([
            'question' => 'Pergunta mínima?',
            'status'   => '0',
        ]);

        $fresh = Faq::query()->findOrFail($faq->id);

        $this->assertSame('Pergunta mínima?', $fresh->pergunta);
        $this->assertNull($fresh->resposta);
        $this->assertNull($fresh->tag);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertNull($fresh->usuario_id);
    }
}
