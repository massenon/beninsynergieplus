<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MemberAssociation;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class MemberAssociationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('content.view');
    }

    public function view(User $user, MemberAssociation $model): bool
    {
        return $user->can('content.view');
    }

    public function create(User $user): bool
    {
        return $user->can('content.update');
    }

    public function update(User $user, MemberAssociation $model): bool
    {
        return $user->can('content.update');
    }

    public function delete(User $user, MemberAssociation $model): bool
    {
        return $user->can('content.update');
    }

    public function restore(User $user, MemberAssociation $model): bool
    {
        return $user->can('content.update');
    }

    public function forceDelete(User $user, MemberAssociation $model): bool
    {
        return $user->can('system.force_delete');
    }
}
