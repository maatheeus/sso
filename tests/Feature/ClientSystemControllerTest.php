<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\ClientSystem;
use App\Models\CompanyClient;
use App\Models\Product;

final class ClientSystemControllerTest extends FeatureTestCase
{
    private const PERMISSIONS = ['clients.view', 'clients.create', 'clients.update', 'clients.delete'];

    private CompanyClient $company;

    protected function setUp(): void
    {
        parent::setUp();

        $this->company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa Teste', 'status' => 1]);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('clients.systems.create', $this->company))->assertRedirect(route('login'));
    }

    public function test_create_is_denied_without_create_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);

        $this->get(route('clients.systems.create', $this->company))->assertForbidden();
    }

    public function test_create_displays_form_with_products(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        Product::query()->forceCreate(['nome' => 'Product X', 'status' => 1]);

        $this->get(route('clients.systems.create', $this->company))
            ->assertOk()
            ->assertViewIs('clients.systems.create')
            ->assertViewHas('client', fn (CompanyClient $client) => $client->id === $this->company->id)
            ->assertViewHas('products', fn ($products) => $products->count() === 1);
    }

    public function test_store_creates_system_under_company(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $product = Product::query()->forceCreate(['nome' => 'Product X', 'status' => 1]);

        $response = $this->post(route('clients.systems.store', $this->company), [
            'product_id'          => $product->id,
            'company_code'        => 'EMP01',
            'description'         => 'New System',
            'database_name'       => 'db_new_system',
            'host'                => 'localhost',
            'driver'              => 'mysqli',
            'username'            => 'root',
            'password'            => 'secret',
            'master_user'         => 'master',
            'status'              => '1',
            'internal'            => '0',
            'client_url'          => 'https://client.example.com',
            'activation_deadline' => '2026-08-01',
            'block_date'          => '2026-09-01',
            'activation_note'     => 'Activate after contract',
        ]);

        $response->assertRedirect(route('clients.show', $this->company));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('banco', [
            'descricao'            => 'New System',
            'nome_banco'           => 'db_new_system',
            'usuario'              => 'root',
            'senha'                => 'secret',
            'driver_db'            => 'mysqli',
            'empresas_clientes_id' => $this->company->id,
            'produtos_id'          => $product->id,
            'status'               => 1,
            'interno'              => 0,
        ]);
    }

    public function test_store_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.systems.create', $this->company))
            ->post(route('clients.systems.store', $this->company), [])
            ->assertRedirect(route('clients.systems.create', $this->company))
            ->assertSessionHasErrors(['database_name', 'username', 'password', 'status', 'internal']);

        $this->assertDatabaseCount('banco', 0);
    }

    public function test_show_displays_system(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem();

        $this->get(route('clients.systems.show', [$this->company, $system]))
            ->assertOk()
            ->assertViewIs('clients.systems.show')
            ->assertViewHas('system', fn (ClientSystem $viewSystem) => $viewSystem->id === $system->id);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem();

        $this->get(route('clients.systems.edit', [$this->company, $system]))
            ->assertOk()
            ->assertViewIs('clients.systems.edit')
            ->assertViewHas('system')
            ->assertViewHas('products');
    }

    public function test_update_changes_data_without_touching_connection(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem(['nome_banco' => 'db_original', 'usuario' => 'user_original', 'senha' => 'senha_original']);

        $response = $this->put(route('clients.systems.update', [$this->company, $system]), [
            'description' => 'Updated Description',
            'status'      => '0',
            'internal'    => '1',
        ]);

        $response->assertRedirect(route('clients.show', $this->company));
        $response->assertSessionHas('success');

        $system->refresh();
        $this->assertSame('Updated Description', $system->descricao);
        $this->assertSame(0, (int) $system->status);
        $this->assertSame(1, (int) $system->interno);
        $this->assertSame('db_original', $system->nome_banco);
        $this->assertSame('user_original', $system->usuario);
        $this->assertSame('senha_original', $system->senha);
    }

    public function test_update_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem();

        $this->from(route('clients.systems.edit', [$this->company, $system]))
            ->put(route('clients.systems.update', [$this->company, $system]), [
                'activation_deadline' => 'not-a-date',
            ])
            ->assertRedirect(route('clients.systems.edit', [$this->company, $system]))
            ->assertSessionHasErrors(['status', 'internal', 'activation_deadline']);
    }

    public function test_destroy_removes_system(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem();

        $this->delete(route('clients.systems.destroy', [$this->company, $system]))
            ->assertRedirect(route('clients.show', $this->company))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('banco', ['id' => $system->id]);
    }

    public function test_destroy_is_denied_without_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $system = $this->createSystem();

        $this->delete(route('clients.systems.destroy', [$this->company, $system]))->assertForbidden();

        $this->assertDatabaseHas('banco', ['id' => $system->id]);
    }

    public function test_toggle_status_deactivates_active_system(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem(['status' => 1]);

        $response = $this->patch(route('clients.systems.toggleStatus', [$this->company, $system]));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(0, (int) $system->fresh()->status);
    }

    public function test_toggle_status_activates_inactive_system(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem(['status' => 0]);

        $response = $this->patch(route('clients.systems.toggleStatus', [$this->company, $system]), [
            'activation_deadline' => now()->addDay()->toDateString(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(1, (int) $system->fresh()->status);
        $this->assertSame(now()->addDay()->toDateString(), $system->fresh()->prazo_ativacao);
    }

    public function test_toggle_status_activation_requires_activation_deadline(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem(['status' => 0]);

        $this->from(route('clients.show', $this->company))
            ->patch(route('clients.systems.toggleStatus', [$this->company, $system]))
            ->assertRedirect(route('clients.show', $this->company))
            ->assertSessionHasErrors(['activation_deadline']);

        $this->assertSame(0, (int) $system->fresh()->status);
    }

    public function test_toggle_status_activation_rejects_past_deadline(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem(['status' => 0]);

        $this->patch(route('clients.systems.toggleStatus', [$this->company, $system]), [
            'activation_deadline' => now()->subDay()->toDateString(),
        ])->assertSessionHasErrors(['activation_deadline']);

        $this->assertSame(0, (int) $system->fresh()->status);
    }

    public function test_toggle_status_is_denied_without_update_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $system = $this->createSystem(['status' => 1]);

        $this->patch(route('clients.systems.toggleStatus', [$this->company, $system]))->assertForbidden();

        $this->assertSame(1, (int) $system->fresh()->status);
    }

    public function test_system_from_another_company_is_not_found_under_this_company(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $otherCompany = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Outra Empresa', 'status' => 1]);
        $system       = $this->createSystem([], $otherCompany);

        $this->get(route('clients.systems.show', [$this->company, $system]))->assertNotFound();
    }

    public function test_bulk_toggle_status_deactivates_selected_active_systems(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $systemA = $this->createSystem(['status' => 1]);
        $systemB = $this->createSystem(['status' => 1]);
        $systemC = $this->createSystem(['status' => 1]);

        $response = $this->from(route('clients.show', $this->company))
            ->post(route('clients.systems.bulkToggleStatus', $this->company), [
                'system_ids' => [$systemA->id, $systemB->id],
            ]);

        $response->assertRedirect(route('clients.show', $this->company));
        $response->assertSessionHas('success');
        $this->assertSame(0, (int) $systemA->fresh()->status);
        $this->assertSame(0, (int) $systemB->fresh()->status);
        $this->assertSame(1, (int) $systemC->fresh()->status);
    }

    public function test_bulk_toggle_status_activates_selected_inactive_systems_with_deadline(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $systemA = $this->createSystem(['status' => 0]);
        $systemB = $this->createSystem(['status' => 0]);

        $response = $this->post(route('clients.systems.bulkToggleStatus', $this->company), [
            'system_ids'          => [$systemA->id, $systemB->id],
            'activation_deadline' => now()->addDay()->toDateString(),
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(1, (int) $systemA->fresh()->status);
        $this->assertSame(now()->addDay()->toDateString(), $systemA->fresh()->prazo_ativacao);
        $this->assertSame(1, (int) $systemB->fresh()->status);
    }

    public function test_bulk_toggle_status_activation_requires_deadline(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $system = $this->createSystem(['status' => 0]);

        $this->from(route('clients.show', $this->company))
            ->post(route('clients.systems.bulkToggleStatus', $this->company), [
                'system_ids' => [$system->id],
            ])
            ->assertSessionHasErrors(['activation_deadline']);

        $this->assertSame(0, (int) $system->fresh()->status);
    }

    public function test_bulk_toggle_status_rejects_systems_from_another_company(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $otherCompany = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Outra Empresa', 'status' => 1]);
        $otherSystem  = $this->createSystem(['status' => 1], $otherCompany);

        $this->from(route('clients.show', $this->company))
            ->post(route('clients.systems.bulkToggleStatus', $this->company), [
                'system_ids' => [$otherSystem->id],
            ])
            ->assertSessionHasErrors(['system_ids.0']);

        $this->assertSame(1, (int) $otherSystem->fresh()->status);
    }

    public function test_bulk_toggle_status_requires_at_least_one_system(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.show', $this->company))
            ->post(route('clients.systems.bulkToggleStatus', $this->company), [])
            ->assertSessionHasErrors(['system_ids']);
    }

    public function test_bulk_toggle_status_is_denied_without_update_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $system = $this->createSystem(['status' => 1]);

        $this->post(route('clients.systems.bulkToggleStatus', $this->company), [
            'system_ids' => [$system->id],
        ])->assertForbidden();

        $this->assertSame(1, (int) $system->fresh()->status);
    }

    private function createSystem(array $overrides = [], ?CompanyClient $company = null): ClientSystem
    {
        static $sequence = 0;
        $sequence++;

        $company ??= $this->company;

        $system = new ClientSystem();
        $system->fill(array_merge([
            'empresas_clientes_id' => $company->id,
            'descricao'            => 'Sistema ' . $sequence,
            'nome_banco'           => 'db_sistema_' . $sequence,
            'usuario'              => 'usuario_' . $sequence,
            'status'               => 1,
            'interno'              => 0,
            'created'              => now(),
        ], $overrides));
        $system->senha = $overrides['senha'] ?? 'senha_' . $sequence;
        $system->save();

        return $system->refresh();
    }
}
