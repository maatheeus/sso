<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Data\Dto\UserDTO;
use App\Models\User;
use App\Services\PasswordService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

readonly class UserRepository
{
    public function __construct(private PasswordService $passwordService) {}

    public function paginateWithFilters(array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        return User::query()
            ->when(! empty($filters['name']), fn (Builder $query) => $query->where('nome', 'like', '%'.$filters['name'].'%'))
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

    public function createUser(UserDTO $data): User
    {
        $user = new User;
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
            'nome' => $data->name,
            'login' => $data->username,
            'email' => $data->email,
            'celular' => $data->phone,
            'acessarSistemas' => $data->canAccessSystems,
            'status' => $data->status,
            'grupo_id' => $data->groupId,
        ]);
        if ($isNew) {
            $user->created = now();
        }
        if (! empty($data->password)) {
            $user->senha = $this->passwordService->generate($data->name, $data->password);
        }
    }
}
