<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ContactMessage;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class ContactMessagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('messages.view');
    }

    public function view(User $user, ContactMessage $model): bool
    {
        return $user->can('messages.view');
    }

    public function create(User $user): bool
    {
        return $user->can('messages.reply');
    }

    public function update(User $user, ContactMessage $model): bool
    {
        return $user->can('messages.reply');
    }

    public function delete(User $user, ContactMessage $model): bool
    {
        return $user->can('messages.delete');
    }

    public function restore(User $user, ContactMessage $model): bool
    {
        return $user->can('messages.delete');
    }

    public function forceDelete(User $user, ContactMessage $model): bool
    {
        return $user->can('system.force_delete');
    }
}
