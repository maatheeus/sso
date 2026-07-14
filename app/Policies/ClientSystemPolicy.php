<?php

declare(strict_types = 1);

namespace App\Policies;

use App\Models\ClientSystem;
use App\Models\User;

final class ClientSystemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('clients.view');
    }

    public function view(User $user, ClientSystem $system): bool
    {
        return $user->hasPermission('clients.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('clients.create');
    }

    public function update(User $user, ClientSystem $system): bool
    {
        return $user->hasPermission('clients.update');
    }

    public function delete(User $user, ClientSystem $system): bool
    {
        return $user->hasPermission('clients.delete');
    }
}
