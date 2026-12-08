<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DonationFund;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class DonationFundPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('donations.view');
    }

    public function view(User $user, DonationFund $model): bool
    {
        return $user->can('donations.view');
    }

    public function create(User $user): bool
    {
        return $user->can('donations.gateways');
    }

    public function update(User $user, DonationFund $model): bool
    {
        return $user->can('donations.gateways');
    }

    public function delete(User $user, DonationFund $model): bool
    {
        return $user->can('donations.gateways');
    }

    public function restore(User $user, DonationFund $model): bool
    {
        return $user->can('donations.gateways');
    }

    public function forceDelete(User $user, DonationFund $model): bool
    {
        return $user->can('system.force_delete');
    }
}
