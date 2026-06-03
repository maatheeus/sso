<?php

namespace App\Data\Dto;

readonly class InformativeDTO
{
    public function __construct(
        public string $level,
        public string $title,
        public ?string $text,
        public bool $status,
        public int $informativeTypeId,
        public int $flexTableId,
        public int $productId,
        public int $clientCompanyId,
        public ?string $startDate,
        public ?string $endDate,
        public ?int $periodicityDays,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            level: $data['level'],
            title: $data['title'],
            text: $data['text'] ?? null,
            status: (bool) $data['status'],
            informativeTypeId: (int) $data['informative_type_id'],
            flexTableId: (int) $data['flex_table_id'],
            productId: (int) $data['product_id'],
            clientCompanyId: (int) $data['client_company_id'],
            startDate: $data['start_date'] ?? null,
            endDate: $data['end_date'] ?? null,
            periodicityDays: isset($data['periodicity_days']) ? (int) $data['periodicity_days'] : null,
        );
    }
}
