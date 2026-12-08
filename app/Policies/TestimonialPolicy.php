<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Testimonial;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class TestimonialPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('content.view');
    }

    public function view(User $user, Testimonial $model): bool
    {
        return $user->can('content.view');
    }

    public function create(User $user): bool
    {
        return $user->can('content.update');
    }

    public function update(User $user, Testimonial $model): bool
    {
        return $user->can('content.update');
    }

    public function delete(User $user, Testimonial $model): bool
    {
        return $user->can('content.update');
    }
}
