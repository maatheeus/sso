<?php

declare(strict_types = 1);

namespace App\Http\Controllers;

use App\Actions\Faqs\CreateFaqAction;
use App\Actions\Faqs\UpdateFaqAction;
use App\Http\Requests\FaqIndexRequest;
use App\Http\Requests\FaqStoreRequest;
use App\Http\Requests\FaqUpdateRequest;
use App\Models\Faq;
use App\Repositories\FaqRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class FaqController extends Controller
{
    public function __construct(private readonly FaqRepository $faqRepository)
    {
        $this->authorizeResource(Faq::class);
    }

    public function index(FaqIndexRequest $request): View
    {
        $filters = $request->filters();
        $faqs    = $this->faqRepository->paginateWithFilters($filters);

        return view('faqs.index', [
            'faqs'  => $faqs,
            'total' => $faqs->total(),
            ...$filters,
        ]);
    }

    public function create(): View
    {
        return view('faqs.create');
    }

    public function store(FaqStoreRequest $request, CreateFaqAction $action): RedirectResponse
    {
        $action->handle($request->validated());

        return to_route('faqs.index')->success(__('messages.faqs.created'));
    }

    public function show(Faq $faq): View
    {
        return view('faqs.show', compact('faq'));
    }

    public function edit(Faq $faq): View
    {
        return view('faqs.edit', compact('faq'));
    }

    public function update(FaqUpdateRequest $request, Faq $faq, UpdateFaqAction $action): RedirectResponse
    {
        $action->handle($faq, $request->validated());

        return to_route('faqs.index')->success(__('messages.faqs.updated'));
    }

    public function destroy(Faq $faq): RedirectResponse
    {
        $faq->delete();

        return to_route('faqs.index')->success(__('messages.faqs.deleted'));
    }
}
