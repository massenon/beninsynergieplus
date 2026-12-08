<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\PageRevision;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class PageRevisionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('pages.view');
    }

    public function view(User $user, PageRevision $model): bool
    {
        return $user->can('pages.view');
    }

    public function create(User $user): bool
    {
        return $user->can('pages.update');
    }

    public function update(User $user, PageRevision $model): bool
    {
        return false;
    }

    public function delete(User $user, PageRevision $model): bool
    {
        return false;
    }
}
