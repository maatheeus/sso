<?php

declare(strict_types = 1);

namespace App\Repositories;

use App\Models\UserGroup;
use Illuminate\Support\Collection;

class UserGroupRepository
{
    private const CACHE_KEY = 'user_groups_all';

    private const CACHE_TTL = 86400;

    public function all(): Collection
    {
        $data = cache()->remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return UserGroup::where('status', 1)->orderBy('nome')->get()->toArray();
        });

        return UserGroup::hydrate($data);
    }
}
