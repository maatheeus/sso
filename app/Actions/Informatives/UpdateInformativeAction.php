<?php

declare(strict_types = 1);

namespace App\Actions\Informatives;

use App\Data\Dto\InformativeDTO;
use App\Models\Informative;
use App\Repositories\InformativeRepository;

final readonly class UpdateInformativeAction
{
    public function __construct(private InformativeRepository $informativeRepository)
    {
    }

    public function handle(Informative $informative, array $data): Informative
    {
        return $this->informativeRepository->updateInformative($informative, InformativeDTO::fromArray($data));
    }
}
