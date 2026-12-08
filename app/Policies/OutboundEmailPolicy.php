<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\OutboundEmail;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class OutboundEmailPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('messages.view');
    }

    public function view(User $user, OutboundEmail $model): bool
    {
        return $user->can('messages.view');
    }

    public function create(User $user): bool
    {
        return $user->can('messages.reply');
    }

    public function update(User $user, OutboundEmail $model): bool
    {
        return false;
    }

    public function delete(User $user, OutboundEmail $model): bool
    {
        return false;
    }
}
