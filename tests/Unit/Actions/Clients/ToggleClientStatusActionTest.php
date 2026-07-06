<?php

declare(strict_types = 1);

namespace Tests\Unit\Actions\Clients;

use App\Actions\Clients\ToggleClientStatusAction;
use App\Models\Client;
use Tests\Concerns\CreatesLegacyTables;
use Tests\TestCase;

class ToggleClientStatusActionTest extends TestCase
{
    use CreatesLegacyTables;

    private ToggleClientStatusAction $action;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacyTables();

        $this->action = app(ToggleClientStatusAction::class);
    }

    public function test_handle_deactivates_active_client(): void
    {
        $client = $this->createClient(['status' => 1]);

        $result = $this->action->handle($client);

        $this->assertSame(0, (int) $result->status);
        $this->assertSame(0, (int) Client::query()->findOrFail($client->id)->status);
    }

    public function test_handle_activates_inactive_client(): void
    {
        $client = $this->createClient(['status' => 0]);

        $result = $this->action->handle($client);

        $this->assertSame(1, (int) $result->status);
        $this->assertSame(1, (int) Client::query()->findOrFail($client->id)->status);
    }

    private function createClient(array $overrides = []): Client
    {
        $client = new Client();
        $client->fill(array_merge([
            'descricao'  => 'Cliente Teste',
            'nome_banco' => 'db_teste',
            'usuario'    => 'usuario',
            'created'    => now(),
        ], $overrides));
        $client->senha = 'senha';
        $client->save();

        return $client->refresh();
    }
}
