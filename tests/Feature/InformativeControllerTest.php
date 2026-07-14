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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('informatives.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_receives_403_on_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('informatives.index'))->assertForbidden();
    }

    public function test_index_lists_informatives(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative(['titulo' => 'Scheduled maintenance']);

        $this->get(route('informatives.index'))
            ->assertOk()
            ->assertViewIs('informatives.index')
            ->assertViewHas('informatives', fn (LengthAwarePaginator $informatives) => $informatives->pluck('id')->contains($informative->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_filters_by_title_level_and_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createInformative(['titulo' => 'Important notice', 'nivel' => 'P', 'status' => 1]);
        $this->createInformative(['titulo' => 'Menu notice', 'nivel' => 'M', 'status' => 1]);
        $this->createInformative(['titulo' => 'Old notice', 'nivel' => 'P', 'status' => 0]);

        $this->get(route('informatives.index', ['title' => 'notice', 'level' => 'P', 'status' => 'ativo']))
            ->assertOk()
            ->assertViewHas('informatives', function (LengthAwarePaginator $informatives) {
                return $informatives->count() === 1 && $informatives->first()->titulo === 'Important notice';
            })
            ->assertViewHas('title', 'notice')
            ->assertViewHas('level', 'P');
    }

    public function test_index_orders_by_title(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createInformative(['titulo' => 'Zeta']);
        $this->createInformative(['titulo' => 'Alpha']);

        $this->get(route('informatives.index', ['orderBy' => 'titulo', 'order' => 'asc']))
            ->assertOk()
            ->assertViewHas('informatives', fn (LengthAwarePaginator $informatives) => $informatives->first()->titulo === 'Alpha');
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('informatives.index'))
            ->get(route('informatives.index', ['level' => 'X', 'status' => 'x', 'orderBy' => 'y', 'order' => 'z']))
            ->assertRedirect(route('informatives.index'))
            ->assertSessionHasErrors(['level', 'status', 'orderBy', 'order']);
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('informatives.create'))
            ->assertOk()
            ->assertViewIs('informatives.create');
    }

    public function test_create_is_denied_without_create_permission(): void
    {
        $this->actingAsUserWithPermissions(['informatives.view']);

        $this->get(route('informatives.create'))->assertForbidden();
    }

    public function test_store_creates_informative(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        [$type, $flex, $product, $company] = $this->createRelated();

        $response = $this->post(route('informatives.store'), [
            'level'               => 'P',
            'title'               => 'New informative',
            'text'                => '<p>Informative content</p>',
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
            'titulo'               => 'New informative',
            'nivel'                => 'P',
            'status'               => 1,
            'tipo_informativo_id'  => $type->id,
            'tabelas_flex_id'      => $flex->id,
            'produtos_id'          => $product->id,
            'empresas_clientes_id' => $company->id,
            'periodicidade_dias'   => 7,
        ]);
    }

    public function test_store_rejects_invalid_payload(): void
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

    public function test_store_rejects_invalid_level_and_end_date_before_start_date(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        [$type, $flex, $product, $company] = $this->createRelated();

        $this->from(route('informatives.create'))
            ->post(route('informatives.store'), [
                'level'               => 'Z',
                'title'               => 'Invalid informative',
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

    public function test_show_displays_informative(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $this->get(route('informatives.show', $informative))
            ->assertOk()
            ->assertViewIs('informatives.show')
            ->assertViewHas('informative', fn (Informative $viewInformative) => $viewInformative->id === $informative->id);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $this->get(route('informatives.edit', $informative))
            ->assertOk()
            ->assertViewIs('informatives.edit')
            ->assertViewHas('informative');
    }

    public function test_update_changes_informative(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $response = $this->put(route('informatives.update', $informative), [
            'level'               => 'M',
            'title'               => 'Updated title',
            'text'                => 'Updated text',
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
            'titulo' => 'Updated title',
            'nivel'  => 'M',
            'status' => 0,
        ]);
    }

    public function test_update_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $this->from(route('informatives.edit', $informative))
            ->put(route('informatives.update', $informative), ['title' => ''])
            ->assertRedirect(route('informatives.edit', $informative))
            ->assertSessionHasErrors(['level', 'title', 'status']);
    }

    public function test_destroy_removes_informative(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $informative = $this->createInformative();

        $this->delete(route('informatives.destroy', $informative))
            ->assertRedirect(route('informatives.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('informativos', ['id' => $informative->id]);
    }

    public function test_destroy_is_denied_without_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['informatives.view']);
        $informative = $this->createInformative();

        $this->delete(route('informatives.destroy', $informative))->assertForbidden();

        $this->assertDatabaseHas('informativos', ['id' => $informative->id]);
    }

    private function createRelated(): array
    {
        return [
            InformativeType::create(['descricao' => 'Test Type', 'sigla' => 'TT', 'status' => 1, 'created' => now()]),
            FlexTable::query()->forceCreate(['nome' => 'flex_test', 'descricao' => 'Test Flex Table']),
            Product::query()->forceCreate(['nome' => 'Test Product', 'status' => 1]),
            CompanyClient::query()->forceCreate(['nome_fantasia' => 'Test Company', 'status' => 1]),
        ];
    }

    private function createInformative(array $overrides = []): Informative
    {
        [$type, $flex, $product, $company] = $this->createRelated();
        $sequence                          = ++self::$sequence;

        return Informative::create(array_merge([
            'nivel'                => 'P',
            'titulo'               => 'Informative ' . $sequence,
            'texto'                => 'Informative text ' . $sequence,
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
