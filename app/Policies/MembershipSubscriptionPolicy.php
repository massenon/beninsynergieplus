<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MembershipSubscription;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class MembershipSubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('members.view');
    }

    public function view(User $user, MembershipSubscription $model): bool
    {
        return $user->can('members.view');
    }

    public function create(User $user): bool
    {
        return $user->can('members.update');
    }

    public function update(User $user, MembershipSubscription $model): bool
    {
        return $user->can('members.update');
    }

    public function delete(User $user, MembershipSubscription $model): bool
    {
        return $user->can('members.delete');
    }
}
