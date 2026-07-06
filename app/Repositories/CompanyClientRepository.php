<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Models\CompanyClient;
use Illuminate\Support\Collection;

class CompanyClientRepository
{
    private const CACHE_KEY = 'company_clients_all';

    private const CACHE_TTL = 3600;

    public function all(): Collection
    {
        $data = cache()->remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return CompanyClient::where('status', 1)->orderBy('nome_fantasia')->get(['id', 'nome_fantasia'])->toArray();
        });

        return CompanyClient::hydrate($data);
    }
}
