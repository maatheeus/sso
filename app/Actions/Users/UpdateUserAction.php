<?php

declare(strict_types = 1);

namespace App\Actions\Users;

use App\Data\Dto\UserDTO;
use App\Models\User;
use App\Repositories\UserRepository;

final readonly class UpdateUserAction
{
    public function __construct(private UserRepository $userRepository)
    {
    }

    public function handle(User $user, array $data): User
    {
        return $this->userRepository->updateUser($user, UserDTO::fromArray($data));
    }
}
