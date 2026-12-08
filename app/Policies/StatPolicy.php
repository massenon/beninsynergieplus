<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Stat;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class StatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('content.view');
    }

    public function view(User $user, Stat $model): bool
    {
        return $user->can('content.view');
    }

    public function create(User $user): bool
    {
        return $user->can('content.update');
    }

    public function update(User $user, Stat $model): bool
    {
        return $user->can('content.update');
    }

    public function delete(User $user, Stat $model): bool
    {
        return $user->can('content.update');
    }
}
