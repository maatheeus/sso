<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\CompanyClientDTO;
use App\Models\CompanyClient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class CompanyClientRepository
{
    private const CACHE_TTL = 600;

    private const CACHE_VERSION_KEY = 'company_clients_cache_version';

    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = CompanyClient::query()
            ->when(!empty($filters['name']), fn (Builder $query) => $query->where(
                fn (Builder $inner) => $inner
                    ->where('nome_fantasia', 'like', '%' . $filters['name'] . '%')
                    ->orWhere('cnpj', 'like', '%' . $filters['name'] . '%')
            ))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', 1))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('status', 0)->orWhereNull('status')))
            ->orderBy('nome_fantasia', ($filters['order'] ?? 'asc') === 'desc' ? 'desc' : 'asc');

        $payload = cache()->remember($this->cacheKey($filters, $perPage), self::CACHE_TTL, function () use ($query, $perPage) {
            $page = $query->select('id')->paginate($perPage);

            return [
                'current_page' => $page->currentPage(),
                'ids'          => $page->pluck('id')->all(),
                'per_page'     => $page->perPage(),
                'total'        => $page->total(),
            ];
        });

        $items = CompanyClient::query()
            ->with(['systems.product'])
            ->whereKey($payload['ids'])
            ->get()
            ->sortBy(fn (CompanyClient $company) => array_search($company->id, $payload['ids'], true))
            ->values();

        return (new \Illuminate\Pagination\LengthAwarePaginator($items, $payload['total'], $payload['per_page'], $payload['current_page'], [
            'path'  => request()->url(),
            'query' => request()->query(),
        ]))->withQueryString();
    }

    public function createCompany(CompanyClientDTO $data): CompanyClient
    {
        $company = new CompanyClient();
        $this->fillCompany($company, $data);
        $company->save();

        return $company;
    }

    public function updateCompany(CompanyClient $company, CompanyClientDTO $data): CompanyClient
    {
        $this->fillCompany($company, $data);
        $company->save();

        return $company;
    }

    public function toggleStatus(CompanyClient $company): CompanyClient
    {
        $company->status = $company->status ? 0 : 1;
        $company->save();

        return $company;
    }

    private function fillCompany(CompanyClient $company, CompanyClientDTO $data): void
    {
        $company->fill([
            'nome_fantasia' => $data->nomeFantasia,
            'cnpj'          => $data->cnpj,
            'status'        => $data->status,
        ]);
    }

    private function cacheKey(array $filters, int $perPage): string
    {
        ksort($filters);

        return 'company_clients_paginated_' . cache()->get(self::CACHE_VERSION_KEY, 1) . '_' . md5(json_encode([
            'filters' => $filters,
            'page'    => request()->integer('page', 1),
            'perPage' => $perPage,
        ]));
    }
}
