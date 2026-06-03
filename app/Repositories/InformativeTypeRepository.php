<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\InformativeTypeDTO;
use App\Models\InformativeType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class InformativeTypeRepository
{
    private const CACHE_TTL = 600;

    private const CACHE_VERSION_KEY = 'informative_types_cache_version';

    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = InformativeType::query()
            ->when(!empty($filters['description']), fn (Builder $query) => $query->where('descricao', 'like', '%' . $filters['description'] . '%'))
            ->when(!empty($filters['initials']), fn (Builder $query) => $query->where('sigla', 'like', '%' . $filters['initials'] . '%'))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', true))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where('status', false))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'descricao',
                fn (Builder $query) => $query->orderBy('descricao', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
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

        $items = InformativeType::query()->whereKey($payload['ids'])->get()->sortBy(fn (InformativeType $informativeType) => array_search($informativeType->id, $payload['ids'], true))->values();

        return (new \Illuminate\Pagination\LengthAwarePaginator($items, $payload['total'], $payload['per_page'], $payload['current_page'], [
            'path'  => request()->url(),
            'query' => request()->query(),
        ]))->withQueryString();
    }

    public function createInformativeType(InformativeTypeDTO $data): InformativeType
    {
        $informativeType = new InformativeType();
        $this->fillInformativeType($informativeType, $data, true);
        $informativeType->save();

        return $informativeType;
    }

    public function updateInformativeType(InformativeType $informativeType, InformativeTypeDTO $data): InformativeType
    {
        $this->fillInformativeType($informativeType, $data);
        $informativeType->save();

        return $informativeType;
    }

    private function fillInformativeType(InformativeType $informativeType, InformativeTypeDTO $data, bool $isNew = false): void
    {
        $informativeType->fill([
            'descricao' => $data->description,
            'sigla'     => $data->initials,
            'status'    => $data->status,
        ]);

        if ($isNew) {
            $informativeType->created = now();
        }
    }

    private function cacheKey(array $filters, int $perPage): string
    {
        ksort($filters);

        return 'informative_types_paginated_' . cache()->get(self::CACHE_VERSION_KEY, 1) . '_' . md5(json_encode([
            'filters' => $filters,
            'page'    => request()->integer('page', 1),
            'perPage' => $perPage,
        ]));
    }
}
