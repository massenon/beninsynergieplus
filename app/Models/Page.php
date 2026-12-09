<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\PageFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Modèle Page (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['key', 'updated_by', 'slug', 'template', 'title', 'h1', 'lead', 'breadcrumb_label', 'parent_id', 'status', 'published_at', 'hero_media_id', 'seo_title', 'seo_description', 'og_title', 'og_description', 'og_image_media_id', 'robots', 'sitemap_priority', 'sitemap_changefreq', 'canonical_path', 'is_system'])]
class Page extends Model
{
    /** @use HasFactory<PageFactory> */
    use HasFactory, HasSource, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'is_system' => 'boolean',
            'sitemap_priority' => 'decimal:1',
            'edited_at' => 'datetime',
        ];
    }

    /** Chemin public : l'accueil a un slug vide et s'affiche « / ». */
    public function path(): string
    {
        return '/'.$this->slug;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id');
    }

    /** @return HasMany<PageSection, $this> */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'page_id')->orderBy('position');
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PageRevision::class, 'page_id');
    }

    public function heroMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'hero_media_id');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_media_id');
    }

    public function navigationItems(): HasMany
    {
        return $this->hasMany(NavigationItem::class, 'page_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /** @param  Builder<static>  $query */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublicationStatus::Published->value)
            ->where(fn (Builder $q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}
