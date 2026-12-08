<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Consent;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class ConsentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('messages.view');
    }

    public function view(User $user, Consent $model): bool
    {
        return $user->can('messages.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Consent $model): bool
    {
        return false;
    }

    public function delete(User $user, Consent $model): bool
    {
        return false;
    }
}
