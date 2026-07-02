<?php

declare(strict_types = 1);

namespace App\Actions\Faqs;

use App\Data\Dto\FaqDTO;
use App\Models\Faq;
use App\Repositories\FaqRepository;

final readonly class CreateFaqAction
{
    public function __construct(private FaqRepository $faqRepository)
    {
    }

    public function handle(array $data): Faq
    {
        return $this->faqRepository->createFaq(FaqDTO::fromArray($data));
    }
}
