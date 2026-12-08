<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Donation;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class DonationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('donations.view');
    }

    public function view(User $user, Donation $model): bool
    {
        return $user->can('donations.view');
    }

    public function create(User $user): bool
    {
        return $user->can('donations.confirm');
    }

    public function update(User $user, Donation $model): bool
    {
        return $user->can('donations.confirm');
    }

    public function delete(User $user, Donation $model): bool
    {
        return $user->can('donations.delete');
    }

    public function restore(User $user, Donation $model): bool
    {
        return $user->can('donations.delete');
    }

    public function forceDelete(User $user, Donation $model): bool
    {
        return $user->can('system.force_delete');
    }
}
