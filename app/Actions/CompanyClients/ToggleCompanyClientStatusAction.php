<?php

declare(strict_types = 1);

namespace App\Actions\CompanyClients;

use App\Models\CompanyClient;
use App\Repositories\CompanyClientRepository;

final readonly class ToggleCompanyClientStatusAction
{
    public function __construct(private CompanyClientRepository $companyClientRepository)
    {
    }

    public function handle(CompanyClient $company): CompanyClient
    {
        return $this->companyClientRepository->toggleStatus($company);
    }
}
