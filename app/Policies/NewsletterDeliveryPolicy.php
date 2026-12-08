<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NewsletterDelivery;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class NewsletterDeliveryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('newsletter.view');
    }

    public function view(User $user, NewsletterDelivery $model): bool
    {
        return $user->can('newsletter.view');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, NewsletterDelivery $model): bool
    {
        return false;
    }

    public function delete(User $user, NewsletterDelivery $model): bool
    {
        return false;
    }
}
