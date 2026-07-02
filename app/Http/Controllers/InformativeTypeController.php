<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\InformativeTypes\CreateInformativeTypeAction;
use App\Actions\InformativeTypes\UpdateInformativeTypeAction;
use App\Http\Requests\InformativeTypeIndexRequest;
use App\Http\Requests\InformativeTypeStoreRequest;
use App\Http\Requests\InformativeTypeUpdateRequest;
use App\Models\InformativeType;
use App\Repositories\InformativeTypeRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class InformativeTypeController extends Controller
{
    public function __construct(private readonly InformativeTypeRepository $informativeTypeRepository)
    {
        $this->authorizeResource(InformativeType::class);
    }

    public function index(InformativeTypeIndexRequest $request): View
    {
        $filters          = $request->filters();
        $informativeTypes = $this->informativeTypeRepository->paginateWithFilters($filters);

        return view('informative-types.index', [
            'informativeTypes' => $informativeTypes,
            'total'            => $informativeTypes->total(),
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('informative-types.create');
    }

    public function store(InformativeTypeStoreRequest $request, CreateInformativeTypeAction $action): RedirectResponse
    {
        $action->handle($request->validated());

        return to_route('informative-types.index')->success(__('messages.informative_types.created'));
    }

    public function show(InformativeType $informativeType): View
    {
        return view('informative-types.show', compact('informativeType'));
    }

    public function edit(InformativeType $informativeType): View
    {
        return view('informative-types.edit', compact('informativeType'));
    }

    public function update(InformativeTypeUpdateRequest $request, InformativeType $informativeType, UpdateInformativeTypeAction $action): RedirectResponse
    {
        $action->handle($informativeType, $request->validated());

        return to_route('informative-types.index')->success(__('messages.informative_types.updated'));
    }

    public function destroy(InformativeType $informativeType): RedirectResponse
    {
        $informativeType->delete();

        return to_route('informative-types.index')->success(__('messages.informative_types.deleted'));
    }
}
