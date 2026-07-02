<?php

declare(strict_types = 1);

namespace App\Actions\Faqs;

use App\Data\Dto\FaqDTO;
use App\Models\Faq;
use App\Repositories\FaqRepository;

final readonly class UpdateFaqAction
{
    public function __construct(private FaqRepository $faqRepository)
    {
    }

    public function handle(Faq $faq, array $data): Faq
    {
        return $this->faqRepository->updateFaq($faq, FaqDTO::fromArray($data));
    }
}
