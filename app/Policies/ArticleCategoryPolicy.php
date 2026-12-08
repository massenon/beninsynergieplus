<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ArticleCategory;
use App\Models\User;

/** Les permissions viennent de ROLES_ET_PERMISSIONS ; le super-administrateur passe par Gate::before. */
class ArticleCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('articles.view');
    }

    public function view(User $user, ArticleCategory $model): bool
    {
        return $user->can('articles.view');
    }

    public function create(User $user): bool
    {
        return $user->can('articles.create');
    }

    public function update(User $user, ArticleCategory $model): bool
    {
        return $user->can('articles.update');
    }

    public function delete(User $user, ArticleCategory $model): bool
    {
        return $user->can('articles.delete');
    }
}
