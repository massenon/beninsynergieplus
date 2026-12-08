<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DonationLedgerEntry;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class DonationLedgerEntryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('donations.view');
    }

    public function view(User $user, DonationLedgerEntry $model): bool
    {
        return $user->can('donations.view');
    }

    public function create(User $user): bool
    {
        return $user->can('donations.confirm');
    }

    public function update(User $user, DonationLedgerEntry $model): bool
    {
        return false;
    }

    public function delete(User $user, DonationLedgerEntry $model): bool
    {
        return false;
    }
}
