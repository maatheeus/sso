<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\CompanyClient;
use App\Models\FlexTable;
use App\Models\Informative;
use App\Models\InformativeType;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

final class InformativeControllerTest extends FeatureTestCase
{
    private const PERMISSIONS = ['informatives.view', 'informatives.create', 'informatives.update', 'informatives.delete'];

    public function test_visitante_e_redirecionado_para_login(): void
    {
        $this->get(route('informatives.index'))->assertRedirect(route('login'));
    }

    public function test_usuario_sem_permissao_recebe_403_no_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('informatives.index'))->assertForbidden();
    }

    public function test_index_lista_informativos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative(['titulo' => 'Manutenção programada']);

        $this->get(route('informatives.index'))
            ->assertOk()
            ->assertViewIs('informatives.index')
            ->assertViewHas('informatives', fn (LengthAwarePaginator $informatives) => $informatives->pluck('id')->contains($informative->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_filtra_por_titulo_nivel_e_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createInformative(['titulo' => 'Aviso importante', 'nivel' => 'P', 'status' => 1]);
        $this->createInformative(['titulo' => 'Aviso de menu', 'nivel' => 'M', 'status' => 1]);
        $this->createInformative(['titulo' => 'Aviso antigo', 'nivel' => 'P', 'status' => 0]);

        $this->get(route('informatives.index', ['title' => 'Aviso', 'level' => 'P', 'status' => 'ativo']))
            ->assertOk()
            ->assertViewHas('informatives', function (LengthAwarePaginator $informatives) {
                return $informatives->count() === 1 && $informatives->first()->titulo === 'Aviso importante';
            })
            ->assertViewHas('title', 'Aviso')
            ->assertViewHas('level', 'P');
    }

    public function test_index_ordena_por_titulo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createInformative(['titulo' => 'Zeta']);
        $this->createInformative(['titulo' => 'Alfa']);

        $this->get(route('informatives.index', ['orderBy' => 'titulo', 'order' => 'asc']))
            ->assertOk()
            ->assertViewHas('informatives', fn (LengthAwarePaginator $informatives) => $informatives->first()->titulo === 'Alfa');
    }

    public function test_index_rejeita_filtros_invalidos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('informatives.index'))
            ->get(route('informatives.index', ['level' => 'X', 'status' => 'x', 'orderBy' => 'y', 'order' => 'z']))
            ->assertRedirect(route('informatives.index'))
            ->assertSessionHasErrors(['level', 'status', 'orderBy', 'order']);
    }

    public function test_create_exibe_formulario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('informatives.create'))
            ->assertOk()
            ->assertViewIs('informatives.create');
    }

    public function test_create_e_negado_sem_permissao_de_criacao(): void
    {
        $this->actingAsUserWithPermissions(['informatives.view']);

        $this->get(route('informatives.create'))->assertForbidden();
    }

    public function test_store_cria_informativo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        [$type, $flex, $product, $company] = $this->createRelated();

        $response = $this->post(route('informatives.store'), [
            'level'               => 'P',
            'title'               => 'Novo informativo',
            'text'                => '<p>Conteúdo do informativo</p>',
            'status'              => '1',
            'informative_type_id' => $type->id,
            'flex_table_id'       => $flex->id,
            'product_id'          => $product->id,
            'client_company_id'   => $company->id,
            'start_date'          => '2026-07-01',
            'end_date'            => '2026-07-31',
            'periodicity_days'    => 7,
        ]);

        $response->assertRedirect(route('informatives.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('informativos', [
            'titulo'               => 'Novo informativo',
            'nivel'                => 'P',
            'status'               => 1,
            'tipo_informativo_id'  => $type->id,
            'tabelas_flex_id'      => $flex->id,
            'produtos_id'          => $product->id,
            'empresas_clientes_id' => $company->id,
            'periodicidade_dias'   => 7,
        ]);
    }

    public function test_store_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('informatives.create'))
            ->post(route('informatives.store'), [])
            ->assertRedirect(route('informatives.create'))
            ->assertSessionHasErrors([
                'level',
                'title',
                'status',
                'informative_type_id',
                'flex_table_id',
                'product_id',
                'client_company_id',
            ]);

        $this->assertDatabaseCount('informativos', 0);
    }

    public function test_store_rejeita_nivel_invalido_e_data_final_anterior_a_inicial(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        [$type, $flex, $product, $company] = $this->createRelated();

        $this->from(route('informatives.create'))
            ->post(route('informatives.store'), [
                'level'               => 'Z',
                'title'               => 'Informativo inválido',
                'status'              => '1',
                'informative_type_id' => $type->id,
                'flex_table_id'       => $flex->id,
                'product_id'          => $product->id,
                'client_company_id'   => $company->id,
                'start_date'          => '2026-07-31',
                'end_date'            => '2026-07-01',
            ])
            ->assertRedirect(route('informatives.create'))
            ->assertSessionHasErrors(['level', 'end_date']);
    }

    public function test_show_exibe_informativo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $this->get(route('informatives.show', $informative))
            ->assertOk()
            ->assertViewIs('informatives.show')
            ->assertViewHas('informative', fn (Informative $viewInformative) => $viewInformative->id === $informative->id);
    }

    public function test_edit_exibe_formulario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $this->get(route('informatives.edit', $informative))
            ->assertOk()
            ->assertViewIs('informatives.edit')
            ->assertViewHas('informative');
    }

    public function test_update_altera_informativo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $response = $this->put(route('informatives.update', $informative), [
            'level'               => 'M',
            'title'               => 'Título atualizado',
            'text'                => 'Texto atualizado',
            'status'              => '0',
            'informative_type_id' => $informative->tipo_informativo_id,
            'flex_table_id'       => $informative->tabelas_flex_id,
            'product_id'          => $informative->produtos_id,
            'client_company_id'   => $informative->empresas_clientes_id,
        ]);

        $response->assertRedirect(route('informatives.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('informativos', [
            'id'     => $informative->id,
            'titulo' => 'Título atualizado',
            'nivel'  => 'M',
            'status' => 0,
        ]);
    }

    public function test_update_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $this->from(route('informatives.edit', $informative))
            ->put(route('informatives.update', $informative), ['title' => ''])
            ->assertRedirect(route('informatives.edit', $informative))
            ->assertSessionHasErrors(['level', 'title', 'status']);
    }

    public function test_destroy_remove_informativo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $this->delete(route('informatives.destroy', $informative))
            ->assertRedirect(route('informatives.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('informativos', ['id' => $informative->id]);
    }

    public function test_destroy_e_negado_sem_permissao_de_exclusao(): void
    {
        $this->actingAsUserWithPermissions(['informatives.view']);
        $informative = $this->createInformative();

        $this->delete(route('informatives.destroy', $informative))->assertForbidden();

        $this->assertDatabaseHas('informativos', ['id' => $informative->id]);
    }

    /**
     * @return array{0: InformativeType, 1: FlexTable, 2: Product, 3: CompanyClient}
     */
    private function createRelated(): array
    {
        return [
            InformativeType::create(['descricao' => 'Tipo Teste', 'sigla' => 'TT', 'status' => 1, 'created' => now()]),
            FlexTable::query()->forceCreate(['nome' => 'flex_teste', 'descricao' => 'Tabela Flex Teste']),
            Product::query()->forceCreate(['nome' => 'Produto Teste', 'status' => 1]),
            CompanyClient::query()->forceCreate(['nome' => 'Empresa Teste', 'status' => 1]),
        ];
    }

    private function createInformative(array $overrides = []): Informative
    {
        [$type, $flex, $product, $company] = $this->createRelated();
        $sequence                          = ++self::$sequence;

        return Informative::create(array_merge([
            'nivel'                => 'P',
            'titulo'               => 'Informativo ' . $sequence,
            'texto'                => 'Texto do informativo ' . $sequence,
            'status'               => 1,
            'created'              => now(),
            'tipo_informativo_id'  => $type->id,
            'tabelas_flex_id'      => $flex->id,
            'produtos_id'          => $product->id,
            'empresas_clientes_id' => $company->id,
            'data_inicio'          => '2026-07-01',
            'data_fim'             => '2026-07-31',
            'periodicidade_dias'   => 7,
        ], $overrides));
    }
}
