<?php

declare(strict_types = 1);

namespace App\Actions\Users;

use App\Data\Dto\UserDTO;
use App\Models\User;
use App\Repositories\UserRepository;

final readonly class CreateUserAction
{
    public function __construct(private UserRepository $userRepository)
    {
    }

    public function handle(array $data): User
    {
        return $this->userRepository->createUser(UserDTO::fromArray($data));
    }
}
