<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\ArticleCategoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Modèle ArticleCategory (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['name', 'slug', 'description', 'position'])]
class ArticleCategory extends Model
{
    /** @use HasFactory<ArticleCategoryFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
        ];
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'category_id');
    }
}
