<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MembershipApplication;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class MembershipApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('applications.view');
    }

    public function view(User $user, MembershipApplication $model): bool
    {
        return $user->can('applications.view');
    }

    public function create(User $user): bool
    {
        return $user->can('applications.review');
    }

    public function update(User $user, MembershipApplication $model): bool
    {
        return $user->can('applications.review');
    }

    public function delete(User $user, MembershipApplication $model): bool
    {
        return $user->can('applications.delete');
    }

    public function restore(User $user, MembershipApplication $model): bool
    {
        return $user->can('applications.delete');
    }

    public function forceDelete(User $user, MembershipApplication $model): bool
    {
        return $user->can('system.force_delete');
    }
}
