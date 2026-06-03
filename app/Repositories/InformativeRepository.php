<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\InformativeDTO;
use App\Models\Informative;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class InformativeRepository
{
    private const CACHE_TTL = 600;

    private const CACHE_VERSION_KEY = 'informatives_cache_version';

    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Informative::query()
            ->when(!empty($filters['title']), fn (Builder $query) => $query->where('titulo', 'like', '%' . $filters['title'] . '%'))
            ->when(!empty($filters['level']), fn (Builder $query) => $query->where('nivel', $filters['level']))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', true))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where('status', false))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'titulo',
                fn (Builder $query) => $query->orderBy('titulo', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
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

        $items = Informative::query()
            ->with(['companyClient', 'flexTable', 'informativeType', 'product'])
            ->whereKey($payload['ids'])
            ->get()
            ->sortBy(fn (Informative $informative) => array_search($informative->id, $payload['ids'], true))
            ->values();

        return (new \Illuminate\Pagination\LengthAwarePaginator($items, $payload['total'], $payload['per_page'], $payload['current_page'], [
            'path'  => request()->url(),
            'query' => request()->query(),
        ]))->withQueryString();
    }

    public function createInformative(InformativeDTO $data): Informative
    {
        $informative = new Informative();
        $this->fillInformative($informative, $data, true);
        $informative->save();

        return $informative;
    }

    public function updateInformative(Informative $informative, InformativeDTO $data): Informative
    {
        $this->fillInformative($informative, $data);
        $informative->save();

        return $informative;
    }

    private function fillInformative(Informative $informative, InformativeDTO $data, bool $isNew = false): void
    {
        $informative->fill([
            'nivel'                => $data->level,
            'titulo'               => $data->title,
            'texto'                => $data->text,
            'status'               => $data->status,
            'tipo_informativo_id'  => $data->informativeTypeId,
            'tabelas_flex_id'      => $data->flexTableId,
            'produtos_id'          => $data->productId,
            'empresas_clientes_id' => $data->clientCompanyId,
            'data_inicio'          => $data->startDate,
            'data_fim'             => $data->endDate,
            'periodicidade_dias'   => $data->periodicityDays,
        ]);

        if ($isNew) {
            $informative->created = now();
        }
    }

    private function cacheKey(array $filters, int $perPage): string
    {
        ksort($filters);

        return 'informatives_paginated_' . cache()->get(self::CACHE_VERSION_KEY, 1) . '_' . md5(json_encode([
            'filters' => $filters,
            'page'    => request()->integer('page', 1),
            'perPage' => $perPage,
        ]));
    }
}
