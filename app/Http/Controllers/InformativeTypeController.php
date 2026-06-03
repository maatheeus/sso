<?php

namespace App\Http\Controllers;

use App\Data\Dto\InformativeTypeDTO;
use App\Http\Requests\{InformativeTypeIndexRequest, InformativeTypeStoreRequest, InformativeTypeUpdateRequest};
use App\Models\InformativeType;
use App\Repositories\InformativeTypeRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InformativeTypeController extends Controller
{
    public function __construct(private InformativeTypeRepository $informativeTypeRepository)
    {
    }

    public function destroy(InformativeType $informativeType): RedirectResponse
    {
        $informativeType->delete();

        return redirect()->route('informative-types.index')->with('success', 'Tipo de informativo excluído com sucesso!');
    }

    public function index(InformativeTypeIndexRequest $request): View
    {
        $filters          = $request->filters();
        $informativeTypes = $this->informativeTypeRepository->paginateWithFilters($filters);
        $total            = $informativeTypes->total();

        return view('informative-types.index', [
            'informativeTypes' => $informativeTypes,
            'total'            => $total,
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('informative-types.create');
    }

    public function store(InformativeTypeStoreRequest $request): RedirectResponse
    {
        $informativeTypeData = InformativeTypeDTO::fromArray($request->validated());
        $this->informativeTypeRepository->createInformativeType($informativeTypeData);

        return redirect()->route('informative-types.index')->with('success', 'Tipo de informativo criado com sucesso!');
    }

    public function edit(InformativeType $informativeType): View
    {
        return view('informative-types.edit', compact('informativeType'));
    }

    public function update(InformativeTypeUpdateRequest $request, InformativeType $informativeType): RedirectResponse
    {
        $informativeTypeData = InformativeTypeDTO::fromArray($request->validated());
        $this->informativeTypeRepository->updateInformativeType($informativeType, $informativeTypeData);

        return redirect()->route('informative-types.index')->with('success', 'Tipo de informativo atualizado com sucesso!');
    }

    public function show(InformativeType $informativeType): View
    {
        return view('informative-types.show', compact('informativeType'));
    }
}
