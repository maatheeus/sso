<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\FaqDTO;
use App\Models\Faq;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class FaqRepository
{
    private const CACHE_TTL = 600;

    private const CACHE_VERSION_KEY = 'faqs_cache_version';

    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Faq::query()
            ->when(!empty($filters['question']), fn (Builder $query) => $query->where('pergunta', 'like', '%' . $filters['question'] . '%'))
            ->when(!empty($filters['tag']), fn (Builder $query) => $query->where('tag', 'like', '%' . $filters['tag'] . '%'))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', true))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where('status', false))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'pergunta',
                fn (Builder $query) => $query->orderBy('pergunta', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
                fn (Builder $query) => $query->orderBy('created', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc')
            );

        $payload = cache()->remember($this->cacheKey($filters, $perPage), self::CACHE_TTL, function () use ($query, $perPage) {
            $page = $query->select('id')->paginate($perPage);

            return [
                'current_page' => $page->currentPage(),
                'ids'          => $page->pluck('id')->all(),
                'per_page'     => $page->perPage(),
                'total'        => $page->total(),
            ];
        });

        $items = Faq::query()
            ->with('user')
            ->whereKey($payload['ids'])
            ->get()
            ->sortBy(fn (Faq $faq) => array_search($faq->id, $payload['ids'], true))
            ->values();

        return (new \Illuminate\Pagination\LengthAwarePaginator($items, $payload['total'], $payload['per_page'], $payload['current_page'], [
            'path'  => request()->url(),
            'query' => request()->query(),
        ]))->withQueryString();
    }

    public function createFaq(FaqDTO $data): Faq
    {
        $faq = new Faq();
        $this->fillFaq($faq, $data, true);
        $faq->save();

        return $faq;
    }

    public function updateFaq(Faq $faq, FaqDTO $data): Faq
    {
        $this->fillFaq($faq, $data);
        $faq->save();

        return $faq;
    }

    private function fillFaq(Faq $faq, FaqDTO $data, bool $isNew = false): void
    {
        $faq->fill([
            'pergunta'   => $data->question,
            'resposta'   => $data->answer,
            'tag'        => $data->tag,
            'status'     => $data->status,
            'usuario_id' => $data->userId ?? auth()->id(),
        ]);

        if ($isNew) {
            $faq->created = now();
        }
    }

    private function cacheKey(array $filters, int $perPage): string
    {
        ksort($filters);

        return 'faqs_paginated_' . cache()->get(self::CACHE_VERSION_KEY, 1) . '_' . md5(json_encode([
            'filters' => $filters,
            'page'    => request()->integer('page', 1),
            'perPage' => $perPage,
        ]));
    }
}
