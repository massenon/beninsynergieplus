<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('media.view');
    }

    public function view(User $user, Media $model): bool
    {
        return $user->can('media.view');
    }

    public function create(User $user): bool
    {
        return $user->can('media.upload');
    }

    public function update(User $user, Media $model): bool
    {
        return $user->can('media.upload');
    }

    public function delete(User $user, Media $model): bool
    {
        return $user->can('media.delete');
    }

    public function restore(User $user, Media $model): bool
    {
        return $user->can('media.delete');
    }

    public function forceDelete(User $user, Media $model): bool
    {
        return $user->can('system.force_delete');
    }
}
