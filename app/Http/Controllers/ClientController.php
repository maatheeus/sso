<?php

namespace App\Http\Controllers;

use App\Data\Dto\ClientDTO;
use App\Http\Requests\{ClientIndexRequest, ClientStoreRequest, ClientUpdateRequest};
use App\Models\Client;
use App\Repositories\ClientRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function __construct(private ClientRepository $clientRepository)
    {
    }

    public function destroy(Client $client): RedirectResponse
    {
        $client->delete();

        return redirect()->route('clients.index')->with('success', 'Cliente excluído com sucesso!');
    }

    public function index(ClientIndexRequest $request): View
    {
        $filters = $request->filters();
        $clients = $this->clientRepository->paginateWithFilters($filters);
        $total   = $clients->total();

        return view('clients.index', [
            'clients' => $clients,
            'total'   => $total,
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('clients.create');
    }

    public function store(ClientStoreRequest $request): RedirectResponse
    {
        $clientData = ClientDTO::fromArray($request->validated());
        $this->clientRepository->createClient($clientData);

        return redirect()->route('clients.index')->with('success', 'Cliente criado com sucesso!');
    }

    public function edit(Client $client): View
    {
        return view('clients.edit', compact('client'));
    }

    public function update(ClientUpdateRequest $request, Client $client): RedirectResponse
    {
        $clientData = ClientDTO::fromArray($request->validated());
        $this->clientRepository->updateClient($client, $clientData);

        return redirect()->route('clients.index')->with('success', 'Cliente atualizado com sucesso!');
    }

    public function show(Client $client): View
    {
        return view('clients.show', compact('client'));
    }
}
