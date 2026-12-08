<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\DonationCertificate;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class DonationCertificatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('donations.view');
    }

    public function view(User $user, DonationCertificate $model): bool
    {
        return $user->can('donations.view');
    }

    public function create(User $user): bool
    {
        return $user->can('donations.confirm');
    }

    public function update(User $user, DonationCertificate $model): bool
    {
        return $user->can('donations.confirm');
    }

    public function delete(User $user, DonationCertificate $model): bool
    {
        return false;
    }
}
