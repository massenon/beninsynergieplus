<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DataRequest;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class DataRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('messages.view');
    }

    public function view(User $user, DataRequest $model): bool
    {
        return $user->can('messages.view');
    }

    public function create(User $user): bool
    {
        return $user->can('messages.reply');
    }

    public function update(User $user, DataRequest $model): bool
    {
        return $user->can('messages.reply');
    }

    public function delete(User $user, DataRequest $model): bool
    {
        return $user->can('messages.delete');
    }
}
