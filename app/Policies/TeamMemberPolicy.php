<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TeamMember;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class TeamMemberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('content.view');
    }

    public function view(User $user, TeamMember $model): bool
    {
        return $user->can('content.view');
    }

    public function create(User $user): bool
    {
        return $user->can('content.update');
    }

    public function update(User $user, TeamMember $model): bool
    {
        return $user->can('content.update');
    }

    public function delete(User $user, TeamMember $model): bool
    {
        return $user->can('content.update');
    }

    public function restore(User $user, TeamMember $model): bool
    {
        return $user->can('content.update');
    }

    public function forceDelete(User $user, TeamMember $model): bool
    {
        return $user->can('system.force_delete');
    }
}
