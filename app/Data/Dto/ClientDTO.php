<?php

namespace App\Data\Dto;

readonly class ClientDTO
{
    public function __construct(
        public string $name,
        public ?string $description,
        public ?string $photo,
        public bool $status,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            description: $data['description'] ?? null,
            photo: $data['photo'] ?? null,
            status: (bool) $data['status'],
        );
    }
}
