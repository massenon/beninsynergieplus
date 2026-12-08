<?php

namespace App\Policies;

use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('users.view');
    }

    public function create(User $user): bool
    {
        return $user->can('users.create');
    }

    public function update(User $user, User $target): bool
    {
        return $user->can('users.update') && ($user->hasRole('super-admin') || ! $target->hasRole('super-admin'));
    }

    public function delete(User $user, User $target): bool
    {
        return $user->can('users.delete') && ! $user->is($target);
    }
}
