<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FaqItem;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class FaqItemPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('content.view');
    }

    public function view(User $user, FaqItem $model): bool
    {
        return $user->can('content.view');
    }

    public function create(User $user): bool
    {
        return $user->can('content.update');
    }

    public function update(User $user, FaqItem $model): bool
    {
        return $user->can('content.update');
    }

    public function delete(User $user, FaqItem $model): bool
    {
        return $user->can('content.update');
    }
}
