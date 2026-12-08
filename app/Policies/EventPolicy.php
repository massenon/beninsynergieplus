<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('events.view');
    }

    public function view(User $user, Event $model): bool
    {
        return $user->can('events.view');
    }

    public function create(User $user): bool
    {
        return $user->can('events.create');
    }

    public function update(User $user, Event $model): bool
    {
        return $user->can('events.update');
    }

    public function delete(User $user, Event $model): bool
    {
        return $user->can('events.delete');
    }

    public function restore(User $user, Event $model): bool
    {
        return $user->can('events.delete');
    }

    public function forceDelete(User $user, Event $model): bool
    {
        return $user->can('system.force_delete');
    }

    public function publish(User $user, Event $model): bool
    {
        return $user->can('events.publish');
    }
}
