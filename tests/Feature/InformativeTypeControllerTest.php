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

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('informative-types.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_receives_403_on_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('informative-types.index'))->assertForbidden();
    }

    public function test_index_lists_types(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType(['descricao' => 'General Announcement']);

        $this->get(route('informative-types.index'))
            ->assertOk()
            ->assertViewIs('informative-types.index')
            ->assertViewHas('informativeTypes', fn (LengthAwarePaginator $types) => $types->pluck('id')->contains($type->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_filters_by_description_initials_and_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createType(['descricao' => 'Red Alert', 'sigla' => 'AV', 'status' => 1]);
        $this->createType(['descricao' => 'Green Alert', 'sigla' => 'AD', 'status' => 1]);
        $this->createType(['descricao' => 'Old Red Alert', 'sigla' => 'AV', 'status' => 0]);

        $this->get(route('informative-types.index', ['description' => 'Alert', 'initials' => 'AV', 'status' => 'ativo']))
            ->assertOk()
            ->assertViewHas('informativeTypes', function (LengthAwarePaginator $types) {
                return $types->count() === 1 && $types->first()->descricao === 'Red Alert';
            })
            ->assertViewHas('description', 'Alert')
            ->assertViewHas('initials', 'AV');
    }

    public function test_index_orders_by_description(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createType(['descricao' => 'Zebra']);
        $this->createType(['descricao' => 'Bee']);

        $this->get(route('informative-types.index', ['orderBy' => 'descricao', 'order' => 'asc']))
            ->assertOk()
            ->assertViewHas('informativeTypes', fn (LengthAwarePaginator $types) => $types->first()->descricao === 'Bee');
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('informative-types.index'))
            ->get(route('informative-types.index', ['initials' => 'ABC', 'status' => 'x', 'orderBy' => 'y', 'order' => 'z']))
            ->assertRedirect(route('informative-types.index'))
            ->assertSessionHasErrors(['initials', 'status', 'orderBy', 'order']);
    }

    public function test_create_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->get(route('informative-types.create'))
            ->assertOk()
            ->assertViewIs('informative-types.create');
    }

    public function test_create_is_denied_without_create_permission(): void
    {
        $this->actingAsUserWithPermissions(['informative-types.view']);

        $this->get(route('informative-types.create'))->assertForbidden();
    }

    public function test_store_creates_type(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $response = $this->post(route('informative-types.store'), [
            'description' => 'New Type',
            'initials'    => 'NT',
            'status'      => '1',
        ]);

        $response->assertRedirect(route('informative-types.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tipo_informativo', [
            'descricao' => 'New Type',
            'sigla'     => 'NT',
            'status'    => 1,
        ]);
    }

    public function test_store_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('informative-types.create'))
            ->post(route('informative-types.store'), ['initials' => 'ABC'])
            ->assertRedirect(route('informative-types.create'))
            ->assertSessionHasErrors(['description', 'initials', 'status']);

        $this->assertDatabaseCount('tipo_informativo', 0);
    }

    public function test_show_displays_type(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $this->get(route('informative-types.show', $type))
            ->assertOk()
            ->assertViewIs('informative-types.show')
            ->assertViewHas('informativeType', fn (InformativeType $viewType) => $viewType->id === $type->id);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $this->get(route('informative-types.edit', $type))
            ->assertOk()
            ->assertViewIs('informative-types.edit')
            ->assertViewHas('informativeType');
    }

    public function test_update_changes_type(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $response = $this->put(route('informative-types.update', $type), [
            'description' => 'Updated Description',
            'initials'    => 'DA',
            'status'      => '0',
        ]);

        $response->assertRedirect(route('informative-types.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('tipo_informativo', [
            'id'        => $type->id,
            'descricao' => 'Updated Description',
            'sigla'     => 'DA',
            'status'    => 0,
        ]);
    }

    public function test_update_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $this->from(route('informative-types.edit', $type))
            ->put(route('informative-types.update', $type), ['description' => '', 'status' => 'maybe'])
            ->assertRedirect(route('informative-types.edit', $type))
            ->assertSessionHasErrors(['description', 'status']);
    }

    public function test_update_is_denied_without_edit_permission(): void
    {
        $this->actingAsUserWithPermissions(['informative-types.view']);
        $type = $this->createType();

        $this->put(route('informative-types.update', $type), [
            'description' => 'Attempt',
            'status'      => '1',
        ])->assertForbidden();
    }

    public function test_destroy_removes_type(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $type = $this->createType();

        $this->delete(route('informative-types.destroy', $type))
            ->assertRedirect(route('informative-types.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('tipo_informativo', ['id' => $type->id]);
    }

    public function test_destroy_is_denied_without_delete_permission(): void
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
            'descricao' => 'Type ' . $sequence,
            'sigla'     => 'T' . ($sequence % 10),
            'status'    => 1,
            'created'   => now(),
        ], $overrides));
    }
}
