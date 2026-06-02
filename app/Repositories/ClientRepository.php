<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\ClientDTO;
use App\Models\Client;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class ClientRepository
{
    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return Client::query()
            ->when(!empty($filters['name']), fn (Builder $query) => $query->where('nome', 'like', '%' . $filters['name'] . '%'))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', true))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where('status', false))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'nome',
                fn (Builder $query) => $query->orderBy('nome', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
                fn (Builder $query) => $query->orderBy('created', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc')
            )
            ->paginate($perPage)
            ->withQueryString();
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

    private function fillClient(Client $client, ClientDTO $data, bool $isNew = false): void
    {
        $client->fill([
            'nome'      => $data->name,
            'descricao' => $data->description,
            'foto'      => $data->photo,
            'status'    => $data->status,
        ]);

        if ($isNew) {
            $client->created = now();
        }
    }
}
