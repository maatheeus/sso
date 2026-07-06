<?php

declare(strict_types = 1);

namespace App\Actions\Clients;

use App\Models\Client;
use App\Repositories\ClientRepository;

final readonly class ToggleClientStatusAction
{
    public function __construct(private ClientRepository $clientRepository)
    {
    }

    public function handle(Client $client): Client
    {
        return $this->clientRepository->toggleStatus($client);
    }
}
