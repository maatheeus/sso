<?php

declare(strict_types = 1);

namespace App\Actions\ClientSystems;

use App\Data\Dto\ClientSystemDTO;
use App\Models\ClientSystem;
use App\Models\CompanyClient;
use App\Repositories\ClientSystemRepository;

final readonly class CreateClientSystemAction
{
    public function __construct(private ClientSystemRepository $clientSystemRepository)
    {
    }

    public function handle(CompanyClient $company, array $data): ClientSystem
    {
        return $this->clientSystemRepository->createSystem($company, ClientSystemDTO::fromArray($data));
    }
}
