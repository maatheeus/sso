<?php

declare(strict_types = 1);

namespace App\Data\Dto;

readonly class CompanyClientDTO
{
    public function __construct(
        public ?string $nomeFantasia,
        public ?string $cnpj,
        public bool $status,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            nomeFantasia: $data['nome_fantasia'] ?? null,
            cnpj: $data['cnpj'] ?? null,
            status: (bool) $data['status'],
        );
    }
}
