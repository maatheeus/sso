<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Informatives;

use App\Actions\Informatives\CreateInformativeAction;
use App\Models\Informative;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class CreateInformativeActionTest extends TestCase
{
    use CreatesDomainTables;

    private CreateInformativeAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(CreateInformativeAction::class);
    }

    public function test_handle_cria_informativo_com_todos_os_campos(): void
    {
        $informative = $this->action->handle([
            'level'               => 'alta',
            'title'               => 'Manutenção programada',
            'text'                => 'O sistema ficará indisponível.',
            'status'              => '1',
            'informative_type_id' => '2',
            'flex_table_id'       => '3',
            'product_id'          => '4',
            'client_company_id'   => '5',
            'start_date'          => '2026-07-01',
            'end_date'            => '2026-07-31',
            'periodicity_days'    => '7',
        ]);

        $this->assertInstanceOf(Informative::class, $informative);
        $this->assertTrue($informative->exists);

        $fresh = Informative::query()->findOrFail($informative->id);

        $this->assertSame('alta', $fresh->nivel);
        $this->assertSame('Manutenção programada', $fresh->titulo);
        $this->assertSame('O sistema ficará indisponível.', $fresh->texto);
        $this->assertSame(1, (int) $fresh->status);
        $this->assertSame(2, (int) $fresh->tipo_informativo_id);
        $this->assertSame(3, (int) $fresh->tabelas_flex_id);
        $this->assertSame(4, (int) $fresh->produtos_id);
        $this->assertSame(5, (int) $fresh->empresas_clientes_id);
        $this->assertSame('2026-07-01', $fresh->data_inicio);
        $this->assertSame('2026-07-31', $fresh->data_fim);
        $this->assertSame(7, (int) $fresh->periodicidade_dias);
        $this->assertNotNull($fresh->created);
    }

    public function test_handle_campos_opcionais_ausentes_ficam_nulos(): void
    {
        $informative = $this->action->handle([
            'level'               => 'baixa',
            'title'               => 'Aviso simples',
            'status'              => '0',
            'informative_type_id' => '1',
            'flex_table_id'       => '1',
            'product_id'          => '1',
            'client_company_id'   => '1',
        ]);

        $fresh = Informative::query()->findOrFail($informative->id);

        $this->assertNull($fresh->texto);
        $this->assertNull($fresh->data_inicio);
        $this->assertNull($fresh->data_fim);
        $this->assertNull($fresh->periodicidade_dias);
        $this->assertSame(0, (int) $fresh->status);
    }
}
