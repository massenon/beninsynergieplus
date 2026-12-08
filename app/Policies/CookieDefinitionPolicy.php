<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\CookieDefinition;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class CookieDefinitionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('settings.view');
    }

    public function view(User $user, CookieDefinition $model): bool
    {
        return $user->can('settings.view');
    }

    public function create(User $user): bool
    {
        return $user->can('settings.update');
    }

    public function update(User $user, CookieDefinition $model): bool
    {
        return $user->can('settings.update');
    }

    public function delete(User $user, CookieDefinition $model): bool
    {
        return $user->can('settings.update');
    }
}
