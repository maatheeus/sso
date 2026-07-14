<?php

declare(strict_types = 1);

namespace Tests\Feature;

use App\Models\ClientSystem;
use App\Models\CompanyClient;
use Illuminate\Pagination\LengthAwarePaginator;

final class CompanyClientControllerTest extends FeatureTestCase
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
        $client = $this->createCompany(['nome_fantasia' => 'Client Alpha']);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertViewIs('clients.index')
            ->assertViewHas('clients', fn (LengthAwarePaginator $clients) => $clients->pluck('id')->contains($client->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_lists_each_clients_systems_inline(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createCompany();
        ClientSystem::create([
            'empresas_clientes_id' => $client->id,
            'descricao'            => 'Sistema Ativo',
            'nome_banco'           => 'db_ativo',
            'usuario'              => 'root',
            'senha'                => 'segredo',
            'status'               => 1,
            'created'              => now(),
        ]);
        ClientSystem::create([
            'empresas_clientes_id' => $client->id,
            'descricao'            => 'Sistema Inativo',
            'nome_banco'           => 'db_inativo',
            'usuario'              => 'root',
            'senha'                => 'segredo',
            'status'               => 0,
            'created'              => now(),
        ]);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('Sistema Ativo')
            ->assertSee('Sistema Inativo')
            ->assertViewHas('clients', function (LengthAwarePaginator $clients) use ($client) {
                return $clients->firstWhere('id', $client->id)->systems->count() === 2;
            });
    }

    public function test_index_filters_by_name_and_status(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createCompany(['nome_fantasia' => 'Alpha Ativo', 'status' => 1]);
        $this->createCompany(['nome_fantasia' => 'Alpha Inativo', 'status' => 0]);
        $this->createCompany(['nome_fantasia' => 'Beta Ativo', 'status' => 1]);

        $this->get(route('clients.index', ['name' => 'Alpha', 'status' => 'inativo']))
            ->assertOk()
            ->assertViewHas('clients', function (LengthAwarePaginator $clients) {
                return $clients->count() === 1 && $clients->first()->nome_fantasia === 'Alpha Inativo';
            })
            ->assertViewHas('name', 'Alpha')
            ->assertViewHas('status', 'inativo');
    }

    public function test_index_lists_client_cnpj(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createCompany(['cnpj' => '11.111.111/0001-11']);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertSee('11.111.111/0001-11');
    }

    public function test_index_rejects_invalid_filters(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.index'))
            ->get(route('clients.index', ['status' => 'x', 'order' => 'z']))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHasErrors(['status', 'order']);
    }

    public function test_create_is_denied_without_create_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);

        $this->get(route('clients.create'))->assertForbidden();
    }

    public function test_store_creates_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $response = $this->post(route('clients.store'), [
            'nome_fantasia' => 'New Client',
            'cnpj'          => '11.111.111/0001-11',
            'status'        => '1',
        ]);

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('empresas_clientes', [
            'nome_fantasia' => 'New Client',
            'cnpj'          => '11.111.111/0001-11',
            'status'        => 1,
        ]);
    }

    public function test_store_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.create'))
            ->post(route('clients.store'), [])
            ->assertRedirect(route('clients.create'))
            ->assertSessionHasErrors(['nome_fantasia', 'status']);

        $this->assertDatabaseCount('empresas_clientes', 0);
    }

    public function test_show_displays_client_with_its_systems(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createCompany();
        $system = ClientSystem::create([
            'empresas_clientes_id' => $client->id,
            'descricao'            => 'Sistema Teste',
            'nome_banco'           => 'db_teste',
            'usuario'              => 'root',
            'senha'                => 'segredo',
            'status'               => 1,
            'created'              => now(),
        ]);

        $this->get(route('clients.show', $client))
            ->assertOk()
            ->assertViewIs('clients.show')
            ->assertViewHas('client', function (CompanyClient $viewClient) use ($client, $system) {
                return $viewClient->id === $client->id
                    && $viewClient->systems->pluck('id')->contains($system->id);
            });
    }

    public function test_edit_displays_form(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createCompany();

        $this->get(route('clients.edit', $client))
            ->assertOk()
            ->assertViewIs('clients.edit')
            ->assertViewHas('client');
    }

    public function test_update_changes_client_data(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createCompany(['nome_fantasia' => 'Original']);

        $response = $this->put(route('clients.update', $client), [
            'nome_fantasia' => 'Updated Name',
            'cnpj'          => '22.222.222/0001-22',
            'status'        => '0',
        ]);

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('success');

        $client->refresh();
        $this->assertSame('Updated Name', $client->nome_fantasia);
        $this->assertSame('22.222.222/0001-22', $client->cnpj);
        $this->assertSame(0, (int) $client->status);
    }

    public function test_update_rejects_invalid_payload(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createCompany();

        $this->from(route('clients.edit', $client))
            ->put(route('clients.update', $client), [])
            ->assertRedirect(route('clients.edit', $client))
            ->assertSessionHasErrors(['nome_fantasia', 'status']);
    }

    public function test_destroy_removes_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createCompany();

        $this->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('empresas_clientes', ['id' => $client->id]);
    }

    public function test_destroy_is_denied_without_delete_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $client = $this->createCompany();

        $this->delete(route('clients.destroy', $client))->assertForbidden();

        $this->assertDatabaseHas('empresas_clientes', ['id' => $client->id]);
    }

    public function test_toggle_status_deactivates_active_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createCompany(['status' => 1]);

        $response = $this->patch(route('clients.toggleStatus', $client));

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $this->assertSame(0, (int) $client->fresh()->status);
    }

    public function test_toggle_status_activates_inactive_client(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createCompany(['status' => 0]);

        $this->patch(route('clients.toggleStatus', $client));

        $this->assertSame(1, (int) $client->fresh()->status);
    }

    public function test_toggle_status_is_denied_without_update_permission(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $client = $this->createCompany(['status' => 1]);

        $this->patch(route('clients.toggleStatus', $client))->assertForbidden();

        $this->assertSame(1, (int) $client->fresh()->status);
    }

    private function createCompany(array $overrides = []): CompanyClient
    {
        static $sequence = 0;
        $sequence++;

        return CompanyClient::query()->forceCreate(array_merge([
            'nome_fantasia' => 'Cliente ' . $sequence,
            'status'        => 1,
        ], $overrides));
    }
}
