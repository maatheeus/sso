<?php

declare(strict_types = 1);

namespace App\Actions\ClientSystems;

use App\Data\Dto\ClientSystemDTO;
use App\Models\ClientSystem;
use App\Repositories\ClientSystemRepository;

final readonly class UpdateClientSystemAction
{
    public function __construct(private ClientSystemRepository $clientSystemRepository)
    {
    }

    public function handle(ClientSystem $system, array $data): ClientSystem
    {
        return $this->clientSystemRepository->updateSystem($system, ClientSystemDTO::fromArray($data));
    }
}
