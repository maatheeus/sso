<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\ClientSystems\CreateClientSystemAction;
use App\Actions\ClientSystems\ToggleClientSystemsStatusAction;
use App\Actions\ClientSystems\ToggleClientSystemStatusAction;
use App\Actions\ClientSystems\UpdateClientSystemAction;
use App\Http\Requests\ClientSystemBulkToggleStatusRequest;
use App\Http\Requests\ClientSystemStoreRequest;
use App\Http\Requests\ClientSystemToggleStatusRequest;
use App\Http\Requests\ClientSystemUpdateRequest;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use App\Repositories\ProductRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class ClientSystemController extends Controller
{
    public function __construct(private readonly ProductRepository $productRepository)
    {
        $this->authorizeResource(ClientSystem::class, 'system');
    }

    public function create(CompanyClient $client): View
    {
        return view('clients.systems.create', ['client' => $client, ...$this->formOptions()]);
    }

    public function store(ClientSystemStoreRequest $request, CompanyClient $client, CreateClientSystemAction $action): RedirectResponse
    {
        $action->handle($client, $request->validated());

        return to_route('clients.show', $client)->success(__('messages.client_systems.created'));
    }

    public function show(CompanyClient $client, ClientSystem $system): View
    {
        return view('clients.systems.show', compact('client', 'system'));
    }

    public function edit(CompanyClient $client, ClientSystem $system): View
    {
        return view('clients.systems.edit', ['client' => $client, 'system' => $system, ...$this->formOptions()]);
    }

    public function update(ClientSystemUpdateRequest $request, CompanyClient $client, ClientSystem $system, UpdateClientSystemAction $action): RedirectResponse
    {
        $action->handle($system, $request->validated());

        return to_route('clients.show', $client)->success(__('messages.client_systems.updated'));
    }

    public function destroy(CompanyClient $client, ClientSystem $system): RedirectResponse
    {
        $system->delete();

        return to_route('clients.show', $client)->success(__('messages.client_systems.deleted'));
    }

    public function toggleStatus(ClientSystemToggleStatusRequest $request, CompanyClient $client, ClientSystem $system, ToggleClientSystemStatusAction $action): RedirectResponse
    {
        $this->authorize('update', $system);

        $system = $action->handle($system, $request->validated('activation_deadline'));

        return back()->success(__($system->status ? 'messages.client_systems.status_activated' : 'messages.client_systems.status_deactivated'));
    }

    public function bulkToggleStatus(ClientSystemBulkToggleStatusRequest $request, CompanyClient $client, ToggleClientSystemsStatusAction $action): RedirectResponse
    {
        $this->authorize('update', new ClientSystem());

        $action->handle($client, $request->validated('system_ids'), $request->validated('activation_deadline'));

        return back()->success(__('messages.client_systems.bulk_status_updated'));
    }

    private function formOptions(): array
    {
        return [
            'products' => $this->productRepository->all(),
        ];
    }
}
