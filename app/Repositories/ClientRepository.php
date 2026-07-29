<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\ClientDTO;
use App\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

readonly class ClientRepository
{
    private const CACHE_TTL = 600;

    private const CACHE_VERSION_KEY = 'clients_cache_version';

    /** @param int[] $ids */
    public function findManyForQuery(array $ids): Collection
    {
        return Client::query()
            ->whereKey($ids)
            ->get(['id', 'descricao', 'nome_banco', 'host', 'driver_db', 'usuario', 'senha']);
    }

    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = Client::query()
            ->when(!empty($filters['name']), fn (Builder $query) => $query->where(
                fn (Builder $inner) => $inner
                    ->where('descricao', 'like', '%' . $filters['name'] . '%')
                    ->orWhere('nome_banco', 'like', '%' . $filters['name'] . '%')
                    ->orWhere('cnpj', 'like', '%' . $filters['name'] . '%')
            ))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', 1))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner->where('status', 0)->orWhereNull('status')))
            ->when(!empty($filters['produto']), fn (Builder $query) => $query->where('produtos_id', $filters['produto']))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'nome',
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

        $items = Client::query()
            ->with(['companyClient:id,nome_fantasia,cnpj', 'product:id,nome'])
            ->whereKey($payload['ids'])
            ->get()
            ->sortBy(fn (Client $client) => array_search($client->id, $payload['ids'], true))
            ->values();

        return (new \Illuminate\Pagination\LengthAwarePaginator($items, $payload['total'], $payload['per_page'], $payload['current_page'], [
            'path'  => request()->url(),
            'query' => request()->query(),
        ]))->withQueryString();
    }

    public function createClient(ClientDTO $data): Client
    {
        $client = new Client();
        $this->fillClient($client, $data, true);
        $client->save();

        return $client;
    }

    public function updateClient(Client $client, ClientDTO $data): Client
    {
        $this->fillClient($client, $data);
        $client->save();

        return $client;
    }

    public function toggleStatus(Client $client): Client
    {
        $client->status = $client->status ? 0 : 1;
        $client->save();

        return $client;
    }

    public function updateCnpj(Client $client, string $cnpj): Client
    {
        $client->cnpj = $cnpj;
        $client->save();

        return $client;
    }

    private function fillClient(Client $client, ClientDTO $data, bool $isNew = false): void
    {
        $client->fill([
            'empresas_clientes_id' => $data->companyClientId,
            'produtos_id'          => $data->productId,
            'codigo_empresa'       => $data->companyCode,
            'descricao'            => $data->description,
            'status'               => $data->status,
            'interno'              => $data->internal,
            'url_cliente'          => $data->clientUrl,
            'prazo_ativacao'       => $data->activationDeadline,
            'data_bloquear'        => $data->blockDate,
            'observacao_ativacao'  => $data->activationNote,
        ]);

        if ($isNew) {
            $client->fill([
                'nome_banco'     => $data->databaseName,
                'host'           => $data->host,
                'driver_db'      => $data->driver,
                'usuario'        => $data->username,
                'usuario_master' => $data->masterUser,
            ]);
            $client->senha   = (string) $data->password;
            $client->created = now();
        }
    }

    private function cacheKey(array $filters, int $perPage): string
    {
        ksort($filters);

        return 'clients_paginated_' . cache()->get(self::CACHE_VERSION_KEY, 1) . '_' . md5(json_encode([
            'filters' => $filters,
            'page'    => request()->integer('page', 1),
            'perPage' => $perPage,
        ]));
    }
}
