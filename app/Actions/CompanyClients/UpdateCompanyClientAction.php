<?php

declare(strict_types = 1);

namespace App\Actions\CompanyClients;

use App\Data\Dto\CompanyClientDTO;
use App\Models\CompanyClient;
use App\Repositories\CompanyClientRepository;

final readonly class UpdateCompanyClientAction
{
    public function __construct(private CompanyClientRepository $companyClientRepository)
    {
    }

    public function handle(CompanyClient $company, array $data): CompanyClient
    {
        return $this->companyClientRepository->updateCompany($company, CompanyClientDTO::fromArray($data));
    }
}
