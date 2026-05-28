<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\GroupInforgeneses;
use Illuminate\Support\Collection;

class GroupInforgenesesRepository
{
    private const string CACHE_KEY = 'group_inforgeneses_all';
    private const int CACHE_TTL = 86400;

    public function all(): Collection
    {
        $data = cache()->remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return GroupInforgeneses::orderBy('nome_fantasia')->get()->toArray();
        });
        return GroupInforgeneses::hydrate($data);
    }
}
