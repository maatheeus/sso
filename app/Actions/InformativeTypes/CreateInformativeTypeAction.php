<?php

declare(strict_types = 1);

namespace App\Actions\InformativeTypes;

use App\Data\Dto\InformativeTypeDTO;
use App\Models\InformativeType;
use App\Repositories\InformativeTypeRepository;

final readonly class CreateInformativeTypeAction
{
    public function __construct(private InformativeTypeRepository $informativeTypeRepository)
    {
    }

    public function handle(array $data): InformativeType
    {
        return $this->informativeTypeRepository->createInformativeType(InformativeTypeDTO::fromArray($data));
    }
}
