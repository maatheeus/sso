<?php

namespace App\Http\Controllers;

use App\Data\Dto\InformativeDTO;
use App\Http\Requests\{InformativeIndexRequest, InformativeStoreRequest, InformativeUpdateRequest};
use App\Models\Informative;
use App\Repositories\InformativeRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class InformativeController extends Controller
{
    public function __construct(private InformativeRepository $informativeRepository)
    {
    }

    public function destroy(Informative $informative): RedirectResponse
    {
        $informative->delete();

        return redirect()->route('informatives.index')->with('success', 'Informativo excluído com sucesso!');
    }

    public function index(InformativeIndexRequest $request): View
    {
        $filters      = $request->filters();
        $informatives = $this->informativeRepository->paginateWithFilters($filters);
        $total        = $informatives->total();

        return view('informatives.index', [
            'informatives' => $informatives,
            'total'        => $total,
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('informatives.create');
    }

    public function store(InformativeStoreRequest $request): RedirectResponse
    {
        $informativeData = InformativeDTO::fromArray($request->validated());
        $this->informativeRepository->createInformative($informativeData);

        return redirect()->route('informatives.index')->with('success', 'Informativo criado com sucesso!');
    }

    public function edit(Informative $informative): View
    {
        return view('informatives.edit', compact('informative'));
    }

    public function update(InformativeUpdateRequest $request, Informative $informative): RedirectResponse
    {
        $informativeData = InformativeDTO::fromArray($request->validated());
        $this->informativeRepository->updateInformative($informative, $informativeData);

        return redirect()->route('informatives.index')->with('success', 'Informativo atualizado com sucesso!');
    }

    public function show(Informative $informative): View
    {
        return view('informatives.show', compact('informative'));
    }
}
