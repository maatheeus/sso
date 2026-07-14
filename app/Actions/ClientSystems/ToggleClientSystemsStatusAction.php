<?php

declare(strict_types = 1);

namespace App\Actions\ClientSystems;

use App\Models\CompanyClient;
use App\Repositories\ClientSystemRepository;

final readonly class ToggleClientSystemsStatusAction
{
    public function __construct(private ClientSystemRepository $clientSystemRepository)
    {
    }

    public function handle(CompanyClient $company, array $systemIds, ?string $activationDeadline = null): int
    {
        return $this->clientSystemRepository->toggleManyStatus($company, $systemIds, $activationDeadline);
    }
}
