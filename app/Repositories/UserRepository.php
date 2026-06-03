<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Data\Dto\UserDTO;
use App\Models\User;
use App\Services\PasswordService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class UserRepository
{
    private const CACHE_TTL = 600;

    private const CACHE_VERSION_KEY = 'users_cache_version';

    public function __construct(private PasswordService $passwordService)
    {
    }

    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = User::query()
            ->when(!empty($filters['name']), fn (Builder $query) => $query->where('nome', 'like', '%' . $filters['name'] . '%'))
            ->when(isset($filters['status']) && $filters['status'] === 'ativo', fn (Builder $query) => $query->where('status', true))
            ->when(isset($filters['status']) && $filters['status'] === 'inativo', fn (Builder $query) => $query->where('status', false))
            ->when(
                isset($filters['orderBy']) && $filters['orderBy'] === 'nome',
                fn (Builder $query) => $query->orderBy('nome', ($filters['order'] ?? 'desc') === 'asc' ? 'asc' : 'desc'),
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

        $items = User::query()->whereKey($payload['ids'])->get()->sortBy(fn (User $user) => array_search($user->id, $payload['ids'], true))->values();

        return (new \Illuminate\Pagination\LengthAwarePaginator($items, $payload['total'], $payload['per_page'], $payload['current_page'], [
            'path'  => request()->url(),
            'query' => request()->query(),
        ]))->withQueryString();
    }

    public function createUser(UserDTO $data): User
    {
        $user = new User();
        $this->fillUser($user, $data, true);
        $user->save();

        return $user;
    }

    public function updateUser(User $user, UserDTO $data): User
    {
        $this->fillUser($user, $data, false);
        $user->save();

        return $user;
    }

    private function fillUser(User $user, UserDTO $data, bool $isNew = false): void
    {
        $user->fill([
            'nome'            => $data->name,
            'login'           => $data->username,
            'email'           => $data->email,
            'celular'         => $data->phone,
            'acessarSistemas' => $data->canAccessSystems,
            'status'          => $data->status,
            'grupo_id'        => $data->groupId,
        ]);

        if ($isNew) {
            $user->created = now();
        }

        if (!empty($data->password)) {
            $user->senha = $this->passwordService->generate($data->name, $data->password);
        }
    }

    private function cacheKey(array $filters, int $perPage): string
    {
        ksort($filters);

        return 'users_paginated_' . cache()->get(self::CACHE_VERSION_KEY, 1) . '_' . md5(json_encode([
            'filters' => $filters,
            'page'    => request()->integer('page', 1),
            'perPage' => $perPage,
        ]));
    }
}
