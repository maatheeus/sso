<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\InformativeType;
use Illuminate\Pagination\LengthAwarePaginator;

final class InformativeTypeControllerTest extends FeatureTestCase
{
    private const PERMISSIONS = [
        'informative-types.view',
        'informative-types.create',
        'informative-types.update',
        'informative-types.delete',
    ];

    public function test_visitante_e_redirecionado_para_login(): void
    {
        $this->get(route('informative-types.index'))->assertRedirect(route('login'));
    }

    public function test_usuario_sem_permissao_recebe_403_no_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('informative-types.index'))->assertForbidden();
    }

    public function test_index_lista_tipos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType(['descricao' => 'Comunicado Geral']);

        $this->get(route('informative-types.index'))
            ->assertOk()
            ->assertViewIs('informative-types.index')
            ->assertViewHas('informativeTypes', fn (LengthAwarePaginator $types) => $types->pluck('id')->contains($type->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_filtra_por_descricao_sigla_e_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createType(['descricao' => 'Alerta Vermelho', 'sigla' => 'AV', 'status' => 1]);
        $this->createType(['descricao' => 'Alerta Verde', 'sigla' => 'AD', 'status' => 1]);
        $this->createType(['descricao' => 'Alerta Vermelho Antigo', 'sigla' => 'AV', 'status' => 0]);

        $this->get(route('informative-types.index', ['description' => 'Alerta', 'initials' => 'AV', 'status' => 'ativo']))
            ->assertOk()
            ->assertViewHas('informativeTypes', function (LengthAwarePaginator $types) {
                return $types->count() === 1 && $types->first()->descricao === 'Alerta Vermelho';
            })
            ->assertViewHas('description', 'Alerta')
            ->assertViewHas('initials', 'AV');
    }

    public function test_index_ordena_por_descricao(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createType(['descricao' => 'Zebra']);
        $this->createType(['descricao' => 'Abelha']);

        $this->get(route('informative-types.index', ['orderBy' => 'descricao', 'order' => 'asc']))
            ->assertOk()
            ->assertViewHas('informativeTypes', fn (LengthAwarePaginator $types) => $types->first()->descricao === 'Abelha');
    }

    public function test_index_rejeita_filtros_invalidos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('informative-types.index'))
            ->get(route('informative-types.index', ['initials' => 'ABC', 'status' => 'x', 'orderBy' => 'y', 'order' => 'z']))
            ->assertRedirect(route('informative-types.index'))
            ->assertSessionHasErrors(['initials', 'status', 'orderBy', 'order']);
    }

    public function test_create_exibe_formulario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('informative-types.create'))
            ->assertOk()
            ->assertViewIs('informative-types.create');
    }

    public function test_create_e_negado_sem_permissao_de_criacao(): void
    {
        $this->actingAsUserWithPermissions(['informative-types.view']);

        $this->get(route('informative-types.create'))->assertForbidden();
    }

    public function test_store_cria_tipo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $response = $this->post(route('informative-types.store'), [
            'description' => 'Novo Tipo',
            'initials'    => 'NT',
            'status'      => '1',
        ]);

        $response->assertRedirect(route('informative-types.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tipo_informativo', [
            'descricao' => 'Novo Tipo',
            'sigla'     => 'NT',
            'status'    => 1,
        ]);
    }

    public function test_store_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('informative-types.create'))
            ->post(route('informative-types.store'), ['initials' => 'ABC'])
            ->assertRedirect(route('informative-types.create'))
            ->assertSessionHasErrors(['description', 'initials', 'status']);

        $this->assertDatabaseCount('tipo_informativo', 0);
    }

    public function test_show_exibe_tipo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $this->get(route('informative-types.show', $type))
            ->assertOk()
            ->assertViewIs('informative-types.show')
            ->assertViewHas('informativeType', fn (InformativeType $viewType) => $viewType->id === $type->id);
    }

    public function test_edit_exibe_formulario(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $this->get(route('informative-types.edit', $type))
            ->assertOk()
            ->assertViewIs('informative-types.edit')
            ->assertViewHas('informativeType');
    }

    public function test_update_altera_tipo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $response = $this->put(route('informative-types.update', $type), [
            'description' => 'Descrição Atualizada',
            'initials'    => 'DA',
            'status'      => '0',
        ]);

        $response->assertRedirect(route('informative-types.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tipo_informativo', [
            'id'        => $type->id,
            'descricao' => 'Descrição Atualizada',
            'sigla'     => 'DA',
            'status'    => 0,
        ]);
    }

    public function test_update_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $this->from(route('informative-types.edit', $type))
            ->put(route('informative-types.update', $type), ['description' => '', 'status' => 'talvez'])
            ->assertRedirect(route('informative-types.edit', $type))
            ->assertSessionHasErrors(['description', 'status']);
    }

    public function test_update_e_negado_sem_permissao_de_edicao(): void
    {
        $this->actingAsUserWithPermissions(['informative-types.view']);
        $type = $this->createType();

        $this->put(route('informative-types.update', $type), [
            'description' => 'Tentativa',
            'status'      => '1',
        ])->assertForbidden();
    }

    public function test_destroy_remove_tipo(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $this->delete(route('informative-types.destroy', $type))
            ->assertRedirect(route('informative-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tipo_informativo', ['id' => $type->id]);
    }

    public function test_destroy_e_negado_sem_permissao_de_exclusao(): void
    {
        $this->actingAsUserWithPermissions(['informative-types.view']);
        $type = $this->createType();

        $this->delete(route('informative-types.destroy', $type))->assertForbidden();

        $this->assertDatabaseHas('tipo_informativo', ['id' => $type->id]);
    }

    private function createType(array $overrides = []): InformativeType
    {
        $sequence = ++self::$sequence;

        return InformativeType::create(array_merge([
            'descricao' => 'Tipo ' . $sequence,
            'sigla'     => 'T' . ($sequence % 10),
            'status'    => 1,
            'created'   => now(),
        ], $overrides));
    }
}
