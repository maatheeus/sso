<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\CompanyClients\CreateCompanyClientAction;
use App\Actions\CompanyClients\ToggleCompanyClientStatusAction;
use App\Actions\CompanyClients\UpdateCompanyClientAction;
use App\Http\Requests\CompanyClientIndexRequest;
use App\Http\Requests\CompanyClientStoreRequest;
use App\Http\Requests\CompanyClientUpdateRequest;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use App\Repositories\CompanyClientRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

final class CompanyClientController extends Controller
{
    public function __construct(private readonly CompanyClientRepository $companyClientRepository)
    {
        $this->authorizeResource(CompanyClient::class, 'client');
    }

    public function index(CompanyClientIndexRequest $request): View
    {
        $filters = $request->filters();
        $clients = $this->companyClientRepository->paginateWithFilters($filters);

        return view('clients.index', [
            'clients' => $clients,
            'total'   => $clients->total(),
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('clients.create');
    }

    public function store(CompanyClientStoreRequest $request, CreateCompanyClientAction $action): RedirectResponse
    {
        $action->handle($request->validated());

        return to_route('clients.index')->success(__('messages.clients.created'));
    }

    public function show(CompanyClient $client): View
    {
        $client->load(['systems.product']);

        return view('clients.show', [
            'client'  => $client,
            'systems' => $this->systemsPayload($client),
        ]);
    }

    public function edit(CompanyClient $client): View
    {
        return view('clients.edit', compact('client'));
    }

    public function update(CompanyClientUpdateRequest $request, CompanyClient $client, UpdateCompanyClientAction $action): RedirectResponse
    {
        $action->handle($client, $request->validated());

        return to_route('clients.index')->success(__('messages.clients.updated'));
    }

    public function destroy(CompanyClient $client): RedirectResponse
    {
        $client->delete();

        return to_route('clients.index')->success(__('messages.clients.deleted'));
    }

    public function toggleStatus(CompanyClient $client, ToggleCompanyClientStatusAction $action): RedirectResponse
    {
        $this->authorize('update', $client);

        $client = $action->handle($client);

        return back()->success(__($client->status ? 'messages.clients.status_activated' : 'messages.clients.status_deactivated'));
    }

    private function systemsPayload(CompanyClient $client): Collection
    {
        return $client->systems
            ->map(fn (ClientSystem $system) => [
                'id'     => $system->id,
                'label'  => ($system->product?->nome ?? 'Sem produto') . ' — ' . ($system->descricao ?? $system->nome_banco),
                'status' => (int) $system->status,
            ])
            ->values();
    }
}
