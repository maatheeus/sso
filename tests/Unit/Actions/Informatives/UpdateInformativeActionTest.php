<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Informatives;

use App\Actions\Informatives\UpdateInformativeAction;
use App\Models\Informative;
use Tests\Concerns\CreatesDomainTables;
use Tests\TestCase;

class UpdateInformativeActionTest extends TestCase
{
    use CreatesDomainTables;

    private UpdateInformativeAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createDomainTables();

        $this->action = app(UpdateInformativeAction::class);
    }

    public function test_handle_atualiza_os_dados_do_informativo(): void
    {
        $informative = $this->createInformative();

        $result = $this->action->handle($informative, [
            'level'               => 'baixa',
            'title'               => 'Título atualizado',
            'text'                => 'Texto atualizado.',
            'status'              => '0',
            'informative_type_id' => '9',
            'flex_table_id'       => '8',
            'product_id'          => '7',
            'client_company_id'   => '6',
            'start_date'          => '2027-01-01',
            'end_date'            => '2027-01-31',
            'periodicity_days'    => '15',
        ]);

        $this->assertSame($informative->id, $result->id);

        $fresh = Informative::query()->findOrFail($informative->id);

        $this->assertSame('baixa', $fresh->nivel);
        $this->assertSame('Título atualizado', $fresh->titulo);
        $this->assertSame('Texto atualizado.', $fresh->texto);
        $this->assertSame(0, (int) $fresh->status);
        $this->assertSame(9, (int) $fresh->tipo_informativo_id);
        $this->assertSame(8, (int) $fresh->tabelas_flex_id);
        $this->assertSame(7, (int) $fresh->produtos_id);
        $this->assertSame(6, (int) $fresh->empresas_clientes_id);
        $this->assertSame('2027-01-01', $fresh->data_inicio);
        $this->assertSame('2027-01-31', $fresh->data_fim);
        $this->assertSame(15, (int) $fresh->periodicidade_dias);
    }

    public function test_handle_nao_altera_a_data_de_criacao(): void
    {
        $informative     = $this->createInformative();
        $createdOriginal = $informative->created;

        $this->action->handle($informative, [
            'level'               => 'alta',
            'title'               => 'Título atualizado',
            'status'              => '1',
            'informative_type_id' => '2',
            'flex_table_id'       => '3',
            'product_id'          => '4',
            'client_company_id'   => '5',
        ]);

        $fresh = Informative::query()->findOrFail($informative->id);

        $this->assertSame($createdOriginal, $fresh->created);
    }

    private function createInformative(): Informative
    {
        $informative                       = new Informative();
        $informative->nivel                = 'alta';
        $informative->titulo               = 'Título original';
        $informative->texto                = 'Texto original.';
        $informative->status               = 1;
        $informative->tipo_informativo_id  = 2;
        $informative->tabelas_flex_id      = 3;
        $informative->produtos_id          = 4;
        $informative->empresas_clientes_id = 5;
        $informative->data_inicio          = '2026-07-01';
        $informative->data_fim             = '2026-07-31';
        $informative->periodicidade_dias   = 7;
        $informative->created              = '2020-01-01 00:00:00';

        $informative->save();

        return $informative;
    }
}
