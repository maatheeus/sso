<?php

namespace App\Data\Dto;

readonly class InformativeTypeDTO
{
    public function __construct(
        public string $description,
        public ?string $initials,
        public bool $status,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            description: $data['description'],
            initials: $data['initials'] ?? null,
            status: (bool) $data['status'],
        );
    }
}
