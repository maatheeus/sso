<?php

namespace App\Data\Dto;

readonly class UserDTO
{
    public function __construct(
        public string $name,
        public string $username,
        public string $email,
        public string $phone,
        public string $canAccessSystems,
        public bool $status,
        public ?string $password,
        public int $groupId,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            username: $data['username'],
            email: $data['email'],
            phone: $data['phone'],
            canAccessSystems: $data['can_access_systems'],
            status: (bool) $data['status'],
            password: $data['password'] ?? null,
            groupId: (int) $data['group_id'],
        );
    }
}
