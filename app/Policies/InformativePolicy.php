<?php

declare(strict_types = 1);

namespace App\Policies;

use App\Models\Informative;
use App\Models\User;

final class InformativePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('informatives.view');
    }

    public function view(User $user, Informative $informative): bool
    {
        return $user->hasPermission('informatives.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('informatives.create');
    }

    public function update(User $user, Informative $informative): bool
    {
        return $user->hasPermission('informatives.update');
    }

    public function delete(User $user, Informative $informative): bool
    {
        return $user->hasPermission('informatives.delete');
    }
}
