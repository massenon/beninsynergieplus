<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class MemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('members.view');
    }

    public function view(User $user, Member $model): bool
    {
        return $user->can('members.view');
    }

    public function create(User $user): bool
    {
        return $user->can('members.create');
    }

    public function update(User $user, Member $model): bool
    {
        return $user->can('members.update');
    }

    public function delete(User $user, Member $model): bool
    {
        return $user->can('members.delete');
    }

    public function restore(User $user, Member $model): bool
    {
        return $user->can('members.delete');
    }

    public function forceDelete(User $user, Member $model): bool
    {
        return $user->can('system.force_delete');
    }
}
