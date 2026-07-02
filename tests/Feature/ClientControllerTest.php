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

    public function test_visitante_e_redirecionado_para_login(): void
    {
        $this->get(route('clients.index'))->assertRedirect(route('login'));
    }

    public function test_usuario_sem_permissao_recebe_403_no_index(): void
    {
        $this->actingAsUserWithoutPermissions();

        $this->get(route('clients.index'))->assertForbidden();
    }

    public function test_index_lista_clientes(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient(['descricao' => 'Cliente Alpha']);

        $this->get(route('clients.index'))
            ->assertOk()
            ->assertViewIs('clients.index')
            ->assertViewHas('clients', fn (LengthAwarePaginator $clients) => $clients->pluck('id')->contains($client->id))
            ->assertViewHas('total', 1);
    }

    public function test_index_filtra_por_nome_e_status(): void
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

    public function test_index_filtra_por_nome_do_banco(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $this->createClient(['descricao' => 'Qualquer', 'nome_banco' => 'db_procurado']);
        $this->createClient(['descricao' => 'Outro', 'nome_banco' => 'db_outro']);

        $this->get(route('clients.index', ['name' => 'procurado']))
            ->assertOk()
            ->assertViewHas('clients', fn (LengthAwarePaginator $clients) => $clients->count() === 1);
    }

    public function test_index_rejeita_filtros_invalidos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.index'))
            ->get(route('clients.index', ['status' => 'x', 'orderBy' => 'y', 'order' => 'z']))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHasErrors(['status', 'orderBy', 'order']);
    }

    public function test_create_exibe_formulario_com_empresas_e_produtos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa X', 'status' => 1]);
        Product::query()->forceCreate(['nome' => 'Produto X', 'status' => 1]);

        $this->get(route('clients.create'))
            ->assertOk()
            ->assertViewIs('clients.create')
            ->assertViewHas('companies', fn ($companies) => $companies->count() === 1)
            ->assertViewHas('products', fn ($products) => $products->count() === 1);
    }

    public function test_create_e_negado_sem_permissao_de_criacao(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);

        $this->get(route('clients.create'))->assertForbidden();
    }

    public function test_store_cria_cliente(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $company = CompanyClient::query()->forceCreate(['nome_fantasia' => 'Empresa X', 'status' => 1]);
        $product = Product::query()->forceCreate(['nome' => 'Produto X', 'status' => 1]);

        $response = $this->post(route('clients.store'), [
            'company_client_id'   => $company->id,
            'product_id'          => $product->id,
            'company_code'        => 'EMP01',
            'description'         => 'Cliente Novo',
            'database_name'       => 'db_cliente_novo',
            'host'                => 'localhost',
            'driver'              => 'mysqli',
            'username'            => 'root',
            'password'            => 'segredo',
            'master_user'         => 'master',
            'status'              => '1',
            'internal'            => '0',
            'client_url'          => 'https://cliente.example.com',
            'activation_deadline' => '2026-08-01',
            'block_date'          => '2026-09-01',
            'activation_note'     => 'Ativar após contrato',
        ]);

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('banco', [
            'descricao'            => 'Cliente Novo',
            'nome_banco'           => 'db_cliente_novo',
            'usuario'              => 'root',
            'senha'                => 'segredo',
            'driver_db'            => 'mysqli',
            'empresas_clientes_id' => $company->id,
            'produtos_id'          => $product->id,
            'status'               => 1,
            'interno'              => 0,
        ]);
    }

    public function test_store_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.create'))
            ->post(route('clients.store'), [])
            ->assertRedirect(route('clients.create'))
            ->assertSessionHasErrors(['database_name', 'username', 'password', 'status', 'internal']);

        $this->assertDatabaseCount('banco', 0);
    }

    public function test_store_rejeita_driver_e_relacionamentos_invalidos(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);

        $this->from(route('clients.create'))
            ->post(route('clients.store'), [
                'company_client_id' => 999999,
                'product_id'        => 999999,
                'database_name'     => 'db_x',
                'driver'            => 'oracle',
                'username'          => 'root',
                'password'          => 'segredo',
                'status'            => '1',
                'internal'          => '0',
            ])
            ->assertRedirect(route('clients.create'))
            ->assertSessionHasErrors(['company_client_id', 'product_id', 'driver']);
    }

    public function test_show_exibe_cliente(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient();

        $this->get(route('clients.show', $client))
            ->assertOk()
            ->assertViewIs('clients.show')
            ->assertViewHas('client', fn (Client $viewClient) => $viewClient->id === $client->id);
    }

    public function test_edit_exibe_formulario(): void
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

    public function test_update_altera_dados_sem_tocar_na_conexao(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient(['nome_banco' => 'db_original', 'usuario' => 'user_original', 'senha' => 'senha_original']);

        $response = $this->put(route('clients.update', $client), [
            'description' => 'Descrição Atualizada',
            'status'      => '0',
            'internal'    => '1',
        ]);

        $response->assertRedirect(route('clients.index'));
        $response->assertSessionHas('success');

        $client->refresh();
        $this->assertSame('Descrição Atualizada', $client->descricao);
        $this->assertSame(0, (int) $client->status);
        $this->assertSame(1, (int) $client->interno);
        // Dados de conexão permanecem intocados na edição
        $this->assertSame('db_original', $client->nome_banco);
        $this->assertSame('user_original', $client->usuario);
        $this->assertSame('senha_original', $client->senha);
    }

    public function test_update_rejeita_payload_invalido(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient();

        $this->from(route('clients.edit', $client))
            ->put(route('clients.update', $client), [
                'activation_deadline' => 'nao-e-data',
            ])
            ->assertRedirect(route('clients.edit', $client))
            ->assertSessionHasErrors(['status', 'internal', 'activation_deadline']);
    }

    public function test_destroy_remove_cliente(): void
    {
        $this->actingAsUserWithPermissions(self::PERMISSIONS);
        $client = $this->createClient();

        $this->delete(route('clients.destroy', $client))
            ->assertRedirect(route('clients.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('banco', ['id' => $client->id]);
    }

    public function test_destroy_e_negado_sem_permissao_de_exclusao(): void
    {
        $this->actingAsUserWithPermissions(['clients.view']);
        $client = $this->createClient();

        $this->delete(route('clients.destroy', $client))->assertForbidden();

        $this->assertDatabaseHas('banco', ['id' => $client->id]);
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
