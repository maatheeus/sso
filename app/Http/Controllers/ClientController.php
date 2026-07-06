<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Clients\CreateClientAction;
use App\Actions\Clients\ToggleClientStatusAction;
use App\Actions\Clients\UpdateClientAction;
use App\Actions\Clients\UpdateClientCnpjAction;
use App\Http\Requests\ClientIndexRequest;
use App\Http\Requests\ClientStoreRequest;
use App\Http\Requests\ClientUpdateCnpjRequest;
use App\Http\Requests\ClientUpdateRequest;
use App\Models\Client;
use App\Repositories\ClientRepository;
use App\Repositories\CompanyClientRepository;
use App\Repositories\ProductRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class ClientController extends Controller
{
    public function __construct(
        private readonly ClientRepository $clientRepository,
        private readonly CompanyClientRepository $companyClientRepository,
        private readonly ProductRepository $productRepository,
    ) {
        $this->authorizeResource(Client::class);
    }

    public function index(ClientIndexRequest $request): View
    {
        $filters = $request->filters();
        $clients = $this->clientRepository->paginateWithFilters($filters);

        return view('clients.index', [
            'clients' => $clients,
            'total'   => $clients->total(),
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('clients.create', $this->formOptions());
    }

    public function store(ClientStoreRequest $request, CreateClientAction $action): RedirectResponse
    {
        $action->handle($request->validated());

        return to_route('clients.index')->success(__('messages.clients.created'));
    }

    public function show(Client $client): View
    {
        return view('clients.show', compact('client'));
    }

    public function edit(Client $client): View
    {
        return view('clients.edit', ['client' => $client, ...$this->formOptions()]);
    }

    public function update(ClientUpdateRequest $request, Client $client, UpdateClientAction $action): RedirectResponse
    {
        $action->handle($client, $request->validated());

        return to_route('clients.index')->success(__('messages.clients.updated'));
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return to_route('clients.index')->success(__('messages.clients.deleted'));
    }

    public function updateCnpj(ClientUpdateCnpjRequest $request, Client $client, UpdateClientCnpjAction $action): RedirectResponse
    {
        $this->authorize('update', $client);

        $action->handle($client, $request->validated('cnpj'));

        return back()->success(__('messages.clients.cnpj_updated'));
    }

    public function toggleStatus(Client $client, ToggleClientStatusAction $action): RedirectResponse
    {
        $this->authorize('update', $client);

        $client = $action->handle($client);

        return back()->success(__($client->status ? 'messages.clients.status_activated' : 'messages.clients.status_deactivated'));
    }

    private function formOptions(): array
    {
        return [
            'companies' => $this->companyClientRepository->all(),
            'products'  => $this->productRepository->all(),
        ];
    }
}
