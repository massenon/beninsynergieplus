<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\InternalNote;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class InternalNotePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('messages.view');
    }

    public function view(User $user, InternalNote $model): bool
    {
        return $user->can('messages.view');
    }

    public function create(User $user): bool
    {
        return $user->can('messages.reply');
    }

    public function update(User $user, InternalNote $model): bool
    {
        return false;
    }

    public function delete(User $user, InternalNote $model): bool
    {
        return false;
    }
}
