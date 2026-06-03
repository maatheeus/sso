<?php

namespace App\Data\Dto;

readonly class FaqDTO
{
    public function __construct(
        public string $question,
        public ?string $answer,
        public ?string $tag,
        public bool $status,
        public ?int $userId,
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            question: $data['question'],
            answer: $data['answer'] ?? null,
            tag: $data['tag'] ?? null,
            status: (bool) $data['status'],
            userId: isset($data['user_id']) ? (int) $data['user_id'] : null,
        );
    }
}
