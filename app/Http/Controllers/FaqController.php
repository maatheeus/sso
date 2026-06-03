<?php

namespace App\Http\Controllers;

use App\Data\Dto\FaqDTO;
use App\Http\Requests\{FaqIndexRequest, FaqStoreRequest, FaqUpdateRequest};
use App\Models\Faq;
use App\Repositories\FaqRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class FaqController extends Controller
{
    public function __construct(private FaqRepository $faqRepository)
    {
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return redirect()->route('faqs.index')->with('success', 'FAQ excluído com sucesso!');
    }

    public function index(FaqIndexRequest $request): View
    {
        $filters = $request->filters();
        $faqs    = $this->faqRepository->paginateWithFilters($filters);
        $total   = $faqs->total();

        return view('faqs.index', [
            'faqs'  => $faqs,
            'total' => $total,
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('faqs.create');
    }

    public function store(FaqStoreRequest $request): RedirectResponse
    {
        $faqData = FaqDTO::fromArray($request->validated());
        $this->faqRepository->createFaq($faqData);

        return redirect()->route('faqs.index')->with('success', 'FAQ criado com sucesso!');
    }

    public function edit(Faq $faq): View
    {
        return view('faqs.edit', compact('faq'));
    }

    public function update(FaqUpdateRequest $request, Faq $faq): RedirectResponse
    {
        $faqData = FaqDTO::fromArray($request->validated());
        $this->faqRepository->updateFaq($faq, $faqData);

        return redirect()->route('faqs.index')->with('success', 'FAQ atualizado com sucesso!');
    }

    public function show(Faq $faq): View
    {
        return view('faqs.show', compact('faq'));
    }
}
