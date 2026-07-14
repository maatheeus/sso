<?php

declare(strict_types = 1);

namespace App\Policies;

use App\Models\CompanyClient;
use App\Models\User;

final class CompanyClientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('clients.view');
    }

    public function view(User $user, CompanyClient $companyClient): bool
    {
        return $user->hasPermission('clients.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('clients.create');
    }

    public function update(User $user, CompanyClient $companyClient): bool
    {
        return $user->hasPermission('clients.update');
    }

    public function delete(User $user, CompanyClient $companyClient): bool
    {
        return $user->hasPermission('clients.delete');
    }
}
