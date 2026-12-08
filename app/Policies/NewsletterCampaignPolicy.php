<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NewsletterCampaign;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class NewsletterCampaignPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('newsletter.view');
    }

    public function view(User $user, NewsletterCampaign $model): bool
    {
        return $user->can('newsletter.view');
    }

    public function create(User $user): bool
    {
        return $user->can('newsletter.view');
    }

    public function update(User $user, NewsletterCampaign $model): bool
    {
        return $user->can('newsletter.view');
    }

    public function delete(User $user, NewsletterCampaign $model): bool
    {
        return $user->can('newsletter.export');
    }
}
