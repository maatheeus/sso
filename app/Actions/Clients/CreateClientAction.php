<?php

declare(strict_types = 1);

namespace App\Actions\Clients;

use App\Data\Dto\ClientDTO;
use App\Models\Client;
use App\Repositories\ClientRepository;

final readonly class CreateClientAction
{
    public function __construct(
        private ClientRepository $clientRepository,
        private UpdateClientCnpjAction $updateClientCnpjAction,
    ) {
    }

    public function handle(array $data): Client
    {
        $dto    = ClientDTO::fromArray($data);
        $client = $this->clientRepository->createClient($dto);

        if ($dto->cnpj !== null) {
            $this->updateClientCnpjAction->handle($client, $dto->cnpj);
        }

        return $client;
    }
}
