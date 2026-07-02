<?php

declare(strict_types = 1);

namespace App\Actions\Clients;

use App\Data\Dto\ClientDTO;
use App\Models\Client;
use App\Repositories\ClientRepository;

final readonly class CreateClientAction
{
    public function __construct(private ClientRepository $clientRepository)
    {
    }

    public function handle(array $data): Client
    {
        return $this->clientRepository->createClient(ClientDTO::fromArray($data));
    }
}
