<?php

declare(strict_types = 1);

namespace App\Policies;

use App\Models\InformativeType;
use App\Models\User;

final class InformativeTypePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('informative-types.view');
    }

    public function view(User $user, InformativeType $informativeType): bool
    {
        return $user->hasPermission('informative-types.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('informative-types.create');
    }

    public function update(User $user, InformativeType $informativeType): bool
    {
        return $user->hasPermission('informative-types.update');
    }

    public function delete(User $user, InformativeType $informativeType): bool
    {
        return $user->hasPermission('informative-types.delete');
    }
}
