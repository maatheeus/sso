<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\Client;
use App\Models\CompanyClient;
use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

final class ClientControllerTest extends FeatureTestCase
{
    private const PERMISSIONS = ['clients.view', 'clients.create', 'clients.update', 'clients.delete'];

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('clients.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_receives_403_on_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('clients.index'))->assertForbidden();
    }

    public function test_index_lists_clients(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient(['descricao' => 'Client Alpha']);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertViewIs('clients.index')
            ->assertViewHas('clients', fn (LengthAwarePaginator $clients) => $clients->pluck('id')->contains($client->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_filters_by_name_and_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createClient(['descricao' => 'Alpha Ativo', 'nome_banco' => 'db_alpha', 'status' => 1]);
        $this->createClient(['descricao' => 'Alpha Inativo', 'nome_banco' => 'db_alpha2', 'status' => 0]);
        $this->createClient(['descricao' => 'Beta Ativo', 'nome_banco' => 'db_beta', 'status' => 1]);

        $this->get(route('clients.index', ['name' => 'Alpha', 'status' => 'inativo']))
            ->assertOk()
            ->assertViewHas('clients', function (LengthAwarePaginator $clients) {
                return $clients->count() === 1 && $clients->first()->descricao === 'Alpha Inativo';
            })
            ->assertViewHas('name', 'Alpha')
            ->assertViewHas('status', 'inativo');
    }

    public function test_index_filters_by_database_name(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createClient(['descricao' => 'Qualquer', 'nome_banco' => 'db_procurado']);
        $this->createClient(['descricao' => 'Outro', 'nome_banco' => 'db_outro']);

        $this->get(route('clients.index', ['name' => 'procurado']))
            ->assertOk()
            ->assertViewHas('clients', fn (LengthAwarePaginator $clients) => $clients->count() === 1);
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.index'))
            ->get(route('clients.index', ['status' => 'x', 'orderBy' => 'y', 'order' => 'z']))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHasErrors(['status', 'orderBy', 'order']);
    }

    public function test_create_displays_form_with_companies_and_products(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Company X', 'status' => 1]);
        Product::query()->forceCreate(['nome' => 'Product X', 'status' => 1]);

        $this->get(route('clients.create'))
            ->assertOk()
            ->assertViewIs('clients.create')
            ->assertViewHas('companies', fn ($companies) => $companies->count() === 1)
            ->assertViewHas('products', fn ($products) => $products->count() === 1);
    }

    public function test_create_does_not_display_inactive_companies_and_products(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Active Company', 'status' => 1]);
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Inactive Company', 'status' => 0]);
        Product::query()->forceCreate(['nome' => 'Active Product', 'status' => 1]);
        Product::query()->forceCreate(['nome' => 'Inactive Product', 'status' => 0]);

        $this->get(route('clients.create'))
            ->assertOk()
            ->assertViewHas('companies', fn ($companies) => $companies->pluck('nome_fantasia')->all() === ['Active Company'])
            ->assertViewHas('products', fn ($products) => $products->pluck('nome')->all() === ['Active Product']);
    }

    public function test_create_is_denied_without_create_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);

        $this->get(route('clients.create'))->assertForbidden();
    }

    public function test_store_creates_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Company X', 'status' => 1]);
        $product = Product::query()->forceCreate(['nome' => 'Product X', 'status' => 1]);

        $response = $this->post(route('clients.store'), [
            'company_client_id'   => $company->id,
            'product_id'          => $product->id,
            'company_code'        => 'EMP01',
            'description'         => 'New Client',
            'database_name'       => 'db_new_client',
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

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('banco', [
            'descricao'            => 'New Client',
            'nome_banco'           => 'db_new_client',
            'usuario'              => 'root',
            'senha'                => 'secret',
            'driver_db'            => 'mysqli',
            'empresas_clientes_id' => $company->id,
            'produtos_id'          => $product->id,
            'status'               => 1,
            'interno'              => 0,
        ]);
    }

    public function test_store_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.create'))
            ->post(route('clients.store'), [])
            ->assertRedirect(route('clients.create'))
            ->assertSessionHasErrors(['database_name', 'username', 'password', 'status', 'internal']);

        $this->assertDatabaseCount('banco', 0);
    }

    public function test_store_rejects_invalid_driver_and_relationships(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.create'))
            ->post(route('clients.store'), [
                'company_client_id' => 999999,
                'product_id'        => 999999,
                'database_name'     => 'db_x',
                'driver'            => 'oracle',
                'username'          => 'root',
                'password'          => 'secret',
                'status'            => '1',
                'internal'          => '0',
            ])
            ->assertRedirect(route('clients.create'))
            ->assertSessionHasErrors(['company_client_id', 'product_id', 'driver']);
    }

    public function test_show_displays_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient();

        $this->get(route('clients.show', $client))
            ->assertOk()
            ->assertViewIs('clients.show')
            ->assertViewHas('client', fn (Client $viewClient) => $viewClient->id === $client->id);
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient();

        $this->get(route('clients.edit', $client))
            ->assertOk()
            ->assertViewIs('clients.edit')
            ->assertViewHas('client')
            ->assertViewHas('companies')
            ->assertViewHas('products');
    }

    public function test_update_changes_data_without_touching_connection(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient(['nome_banco' => 'db_original', 'usuario' => 'user_original', 'senha' => 'senha_original']);

        $response = $this->put(route('clients.update', $client), [
            'description' => 'Updated Description',
            'status'      => '0',
            'internal'    => '1',
        ]);

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('success');

        $client->refresh();
        $this->assertSame('Updated Description', $client->descricao);
        $this->assertSame(0, (int) $client->status);
        $this->assertSame(1, (int) $client->interno);
        $this->assertSame('db_original', $client->nome_banco);
        $this->assertSame('user_original', $client->usuario);
        $this->assertSame('senha_original', $client->senha);
    }

    public function test_update_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient();

        $this->from(route('clients.edit', $client))
            ->put(route('clients.update', $client), [
                'activation_deadline' => 'not-a-date',
            ])
            ->assertRedirect(route('clients.edit', $client))
            ->assertSessionHasErrors(['status', 'internal', 'activation_deadline']);
    }

    public function test_destroy_removes_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient();

        $this->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('banco', ['id' => $client->id]);
    }

    public function test_destroy_is_denied_without_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $client = $this->createClient();

        $this->delete(route('clients.destroy', $client))->assertForbidden();

        $this->assertDatabaseHas('banco', ['id' => $client->id]);
    }

    public function test_index_lists_client_cnpj(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createClient(['cnpj' => '11.111.111/0001-11']);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('11.111.111/0001-11');
    }

    public function test_update_cnpj_changes_only_that_client_cnpj(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Company X', 'status' => 1]);
        $client  = $this->createClient(['empresas_clientes_id' => $company->id, 'cnpj' => '11.111.111/0001-11']);
        $sibling = $this->createClient(['empresas_clientes_id' => $company->id, 'cnpj' => '11.111.111/0001-11']);

        $response = $this->patch(route('clients.updateCnpj', $client), ['cnpj' => '22.222.222/0001-22']);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame('22.222.222/0001-22', $client->fresh()->cnpj);
        $this->assertSame('11.111.111/0001-11', $sibling->fresh()->cnpj);
    }

    public function test_update_cnpj_is_denied_without_update_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $client = $this->createClient(['cnpj' => '11.111.111/0001-11']);

        $this->patch(route('clients.updateCnpj', $client), ['cnpj' => '22.222.222/0001-22'])->assertForbidden();

        $this->assertSame('11.111.111/0001-11', $client->fresh()->cnpj);
    }

    public function test_toggle_status_deactivates_active_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient(['status' => 1]);

        $response = $this->patch(route('clients.toggleStatus', $client));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(0, (int) $client->fresh()->status);
    }

    public function test_toggle_status_activates_inactive_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient(['status' => 0]);

        $this->patch(route('clients.toggleStatus', $client));

        $this->assertSame(1, (int) $client->fresh()->status);
    }

    public function test_toggle_status_is_denied_without_update_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $client = $this->createClient(['status' => 1]);

        $this->patch(route('clients.toggleStatus', $client))->assertForbidden();

        $this->assertSame(1, (int) $client->fresh()->status);
    }

    private function createClient(array $overrides = []): Client
    {
        $sequence = ++self::$sequence;

        $client = new Client();
        $client->fill(array_merge([
            'descricao'  => 'Cliente ' . $sequence,
            'nome_banco' => 'db_cliente_' . $sequence,
            'usuario'    => 'usuario_' . $sequence,
            'status'     => 1,
            'interno'    => 0,
            'created'    => now(),
        ], $overrides));
        $client->senha = $overrides['senha'] ?? 'senha_' . $sequence;
        $client->save();

        return $client->refresh();
    }
}
