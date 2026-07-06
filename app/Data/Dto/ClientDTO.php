<?php

declare(strict_types = 1);

namespace App\Data\Dto;

readonly class ClientDTO
{
    public function __construct(
        public ?int $companyClientId,
        public ?int $productId,
        public ?string $companyCode,
        public ?string $description,
        public ?string $databaseName,
        public ?string $host,
        public ?string $driver,
        public ?string $username,
        public ?string $password,
        public ?string $masterUser,
        public bool $status,
        public bool $internal,
        public ?string $clientUrl,
        public ?string $activationDeadline,
        public ?string $blockDate,
        public ?string $activationNote,
        public ?string $cnpj,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            companyClientId: isset($data['company_client_id']) ? (int) $data['company_client_id'] : null,
            productId: isset($data['product_id']) ? (int) $data['product_id'] : null,
            companyCode: $data['company_code'] ?? null,
            description: $data['description'] ?? null,
            databaseName: $data['database_name'] ?? null,
            host: $data['host'] ?? null,
            driver: $data['driver'] ?? null,
            username: $data['username'] ?? null,
            password: $data['password'] ?? null,
            masterUser: $data['master_user'] ?? null,
            status: (bool) $data['status'],
            internal: (bool) ($data['internal'] ?? false),
            clientUrl: $data['client_url'] ?? null,
            activationDeadline: $data['activation_deadline'] ?? null,
            blockDate: $data['block_date'] ?? null,
            activationNote: $data['activation_note'] ?? null,
            cnpj: $data['cnpj'] ?? null,
        );
    }
}
