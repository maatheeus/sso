<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Informatives\CreateInformativeAction;
use App\Actions\Informatives\UpdateInformativeAction;
use App\Http\Requests\InformativeIndexRequest;
use App\Http\Requests\InformativeStoreRequest;
use App\Http\Requests\InformativeUpdateRequest;
use App\Models\Informative;
use App\Repositories\InformativeRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class InformativeController extends Controller
{
    public function __construct(private readonly InformativeRepository $informativeRepository)
    {
        $this->authorizeResource(Informative::class);
    }

    public function index(InformativeIndexRequest $request): View
    {
        $filters      = $request->filters();
        $informatives = $this->informativeRepository->paginateWithFilters($filters);

        return view('informatives.index', [
            'informatives' => $informatives,
            'total'        => $informatives->total(),
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('informatives.create');
    }

    public function store(InformativeStoreRequest $request, CreateInformativeAction $action): RedirectResponse
    {
        $action->handle($request->validated());

        return to_route('informatives.index')->success(__('messages.informatives.created'));
    }

    public function show(Informative $informative): View
    {
        return view('informatives.show', compact('informative'));
    }

    public function edit(Informative $informative): View
    {
        return view('informatives.edit', compact('informative'));
    }

    public function update(InformativeUpdateRequest $request, Informative $informative, UpdateInformativeAction $action): RedirectResponse
    {
        $action->handle($informative, $request->validated());

        return to_route('informatives.index')->success(__('messages.informatives.updated'));
    }

    public function destroy(Informative $informative): RedirectResponse
    {
        $informative->delete();

        return to_route('informatives.index')->success(__('messages.informatives.deleted'));
    }
}
