<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\InformativeTypes;

use App\Actions\InformativeTypes\UpdateInformativeTypeAction;
use App\Models\InformativeType;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class UpdateInformativeTypeActionTest extends TestCase
{
    use CreatesDomainTables;

    private UpdateInformativeTypeAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(UpdateInformativeTypeAction::class);
    }

    public function test_handle_atualiza_os_dados_do_tipo(): void
    {
        $informativeType = $this->createInformativeType();

        $result = $this->action->handle($informativeType, [
            'description' => 'Descrição Atualizada',
            'initials'    => 'DA',
            'status'      => '0',
        ]);

        $this->assertSame($informativeType->id, $result->id);

        $fresh = InformativeType::query()->findOrFail($informativeType->id);

        $this->assertSame('Descrição Atualizada', $fresh->descricao);
        $this->assertSame('DA', $fresh->sigla);
        $this->assertSame(0, (int) $fresh->status);
    }

    public function test_handle_nao_altera_a_data_de_criacao(): void
    {
        $informativeType = $this->createInformativeType();
        $createdOriginal = $informativeType->created;

        $this->action->handle($informativeType, [
            'description' => 'Descrição Atualizada',
            'status'      => '1',
        ]);

        $fresh = InformativeType::query()->findOrFail($informativeType->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    private function createInformativeType(): InformativeType
    {
        $informativeType            = new InformativeType();
        $informativeType->descricao = 'Comunicado Geral';
        $informativeType->sigla     = 'CG';
        $informativeType->status    = 1;
        $informativeType->created   = '2020-01-01 00:00:00';

        $informativeType->save();

        return $informativeType;
    }
}
