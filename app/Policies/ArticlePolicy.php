<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('articles.view');
    }

    public function view(User $user, Article $model): bool
    {
        return $user->can('articles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('articles.create');
    }

    public function update(User $user, Article $model): bool
    {
        return $user->can('articles.update');
    }

    public function delete(User $user, Article $model): bool
    {
        return $user->can('articles.delete');
    }

    public function restore(User $user, Article $model): bool
    {
        return $user->can('articles.delete');
    }

    public function forceDelete(User $user, Article $model): bool
    {
        return $user->can('system.force_delete');
    }

    public function publish(User $user, Article $model): bool
    {
        return $user->can('articles.publish');
    }
}
