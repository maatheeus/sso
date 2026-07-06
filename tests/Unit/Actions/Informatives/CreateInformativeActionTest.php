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

    public function test_handle_creates_informative_with_all_fields(): void
    {
        $informative = $this->action->handle([
            'level'               => 'high',
            'title'               => 'Scheduled maintenance',
            'text'                => 'The system will be unavailable.',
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

        $this->assertSame('high', $fresh->nivel);
        $this->assertSame('Scheduled maintenance', $fresh->titulo);
        $this->assertSame('The system will be unavailable.', $fresh->texto);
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

    public function test_handle_missing_optional_fields_are_null(): void
    {
        $informative = $this->action->handle([
            'level'               => 'low',
            'title'               => 'Simple notice',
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
