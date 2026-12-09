<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublicationStatus;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\ArticleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Modèle Article (voir docs/BASE_DE_DONNEES.md).
 *
 * @property Carbon|null $published_at
 * @property list<array{question?: string, answer?: string}>|null $faq
 */
#[Fillable(['slug', 'title', 'excerpt', 'body', 'category_id', 'cover_media_id', 'image_alt', 'image_title', 'image_brief', 'author_name', 'reading_time', 'status', 'published_at', 'meta_title', 'meta_description', 'og_image_media_id', 'faq', 'sources', 'to_verify'])]
class Article extends Model
{
    /** @use HasFactory<ArticleFactory> */
    use HasFactory, HasSource, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'status' => PublicationStatus::class,
            'published_at' => 'datetime',
            'faq' => 'array',
            'sources' => 'array',
            'to_verify' => 'array',
            'edited_at' => 'datetime',
        ];
    }

    /** Vrai tant qu'un passage « [À compléter par BESYP : …] » subsiste : l'article ne doit pas être publié. */
    public function hasPlaceholders(): bool
    {
        return str_contains((string) $this->body, '[À compléter');
    }

    /** @return BelongsTo<ArticleCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ArticleCategory::class, 'category_id');
    }

    public function cover(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'cover_media_id');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_media_id');
    }

    /** @return BelongsToMany<Tag, $this> */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag', 'article_id', 'tag_id');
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
