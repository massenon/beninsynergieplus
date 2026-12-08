<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pages.view');
    }

    public function view(User $user, Page $model): bool
    {
        return $user->can('pages.view');
    }

    public function create(User $user): bool
    {
        return $user->can('pages.update');
    }

    public function update(User $user, Page $model): bool
    {
        return $user->can('pages.update');
    }

    public function delete(User $user, Page $model): bool
    {
        return $user->can('pages.publish') && ! $model->is_system;
    }

    public function restore(User $user, Page $model): bool
    {
        return $user->can('pages.publish');
    }

    public function forceDelete(User $user, Page $model): bool
    {
        return $user->can('system.force_delete');
    }

    public function publish(User $user, Page $model): bool
    {
        return $user->can('pages.publish');
    }
}
