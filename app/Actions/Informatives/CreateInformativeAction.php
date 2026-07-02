<?php

declare(strict_types = 1);

namespace App\Actions\Informatives;

use App\Data\Dto\InformativeDTO;
use App\Models\Informative;
use App\Repositories\InformativeRepository;

final readonly class CreateInformativeAction
{
    public function __construct(private InformativeRepository $informativeRepository)
    {
    }

    public function handle(array $data): Informative
    {
        return $this->informativeRepository->createInformative(InformativeDTO::fromArray($data));
    }
}
