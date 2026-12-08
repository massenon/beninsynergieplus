<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NewsletterSubscriber;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class NewsletterSubscriberPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('newsletter.view');
    }

    public function view(User $user, NewsletterSubscriber $model): bool
    {
        return $user->can('newsletter.view');
    }

    public function create(User $user): bool
    {
        return $user->can('newsletter.view');
    }

    public function update(User $user, NewsletterSubscriber $model): bool
    {
        return $user->can('newsletter.view');
    }

    public function delete(User $user, NewsletterSubscriber $model): bool
    {
        return $user->can('newsletter.export');
    }
}
