<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Content;

use App\Livewire\Admin\Resources\ResourceManager;
use App\Models\ArticleCategory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Catégories d'articles. */
class ArticleCategories extends ResourceManager
{
    protected function model(): string
    {
        return ArticleCategory::class;
    }

    protected function title(): string
    {
        return 'Actualités : catégories';
    }

    protected function singular(): string
    {
        return 'catégorie';
    }

    protected function searchable(): array
    {
        return ['name', 'slug'];
    }

    protected function columns(): array
    {
        return [
            'name' => ['label' => 'Nom', 'sort' => 'name', 'value' => fn (ArticleCategory $c) => $c->name],
            'slug' => ['label' => 'Adresse', 'value' => fn (ArticleCategory $c) => $c->slug],
            'articles' => ['label' => 'Articles', 'value' => fn (ArticleCategory $c) => (string) $c->articles()->count()],
        ];
    }

    protected function fields(): array
    {
        return [
            'name' => ['label' => 'Nom', 'type' => 'text', 'required' => true, 'max' => 120],
            'slug' => ['label' => 'Adresse (slug)', 'type' => 'text', 'max' => 140, 'help' => 'Laissez vide pour la créer à partir du nom.'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rows' => 3, 'max' => 600],
            'position' => ['label' => 'Ordre', 'type' => 'number', 'default' => '0', 'null' => false],
        ];
    }

    protected function extraRules(?Model $model): array
    {
        return ['form.slug' => ['nullable', 'regex:/^[a-z0-9-]+$/', Rule::unique('article_categories', 'slug')->ignore($model?->getKey())]];
    }

    protected function prepare(array $attrs, ?Model $model): array
    {
        $attrs['slug'] = $attrs['slug'] ?: Str::slug((string) $attrs['name']);

        return $attrs;
    }

    protected function deletionBlock(Model $model): ?string
    {
        return $model->articles()->exists() ? 'Cette catégorie contient des articles : déplacez-les d’abord.' : null;
    }
}
