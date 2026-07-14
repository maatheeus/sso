<?php

declare(strict_types = 1);

namespace App\Actions\ClientSystems;

use App\Models\ClientSystem;
use App\Repositories\ClientSystemRepository;

final readonly class ToggleClientSystemStatusAction
{
    public function __construct(private ClientSystemRepository $clientSystemRepository)
    {
    }

    public function handle(ClientSystem $system, ?string $activationDeadline = null): ClientSystem
    {
        return $this->clientSystemRepository->toggleStatus($system, $activationDeadline);
    }
}
