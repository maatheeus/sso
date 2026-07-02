<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\InformativeTypes;

use App\Actions\InformativeTypes\CreateInformativeTypeAction;
use App\Models\InformativeType;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class CreateInformativeTypeActionTest extends TestCase
{
    use CreatesDomainTables;

    private CreateInformativeTypeAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(CreateInformativeTypeAction::class);
    }

    public function test_handle_cria_tipo_de_informativo(): void
    {
        $informativeType = $this->action->handle([
            'description' => 'Comunicado Geral',
            'initials'    => 'CG',
            'status'      => '1',
        ]);

        $this->assertInstanceOf(InformativeType::class, $informativeType);
        $this->assertTrue($informativeType->exists);

        $fresh = InformativeType::query()->findOrFail($informativeType->id);

        $this->assertSame('Comunicado Geral', $fresh->descricao);
        $this->assertSame('CG', $fresh->sigla);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertNotNull($fresh->created);
    }

    public function test_handle_sem_sigla_deixa_sigla_nula(): void
    {
        $informativeType = $this->action->handle([
            'description' => 'Sem Sigla',
            'status'      => '0',
        ]);

        $fresh = InformativeType::query()->findOrFail($informativeType->id);

        $this->assertSame('Sem Sigla', $fresh->descricao);
        $this->assertNull($fresh->sigla);
        $this->assertSame(0, (int) $fresh->status);
    }
}
