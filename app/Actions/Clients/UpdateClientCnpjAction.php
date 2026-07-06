<?php

declare(strict_types = 1);

namespace App\Actions\Clients;

use App\Models\Client;
use App\Repositories\ClientRepository;

final readonly class UpdateClientCnpjAction
{
    public function __construct(private ClientRepository $clientRepository)
    {
    }

    public function handle(Client $client, string $cnpj): void
    {
        $this->clientRepository->updateCnpj($client, $cnpj);
    }
}
