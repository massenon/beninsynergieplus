<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DatePrecision;
use App\Enums\EventCategory;
use App\Enums\PublicationStatus;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Modèle Event (voir docs/BASE_DE_DONNEES.md).
 *
 * @property EventCategory $category
 * @property array<string, mixed>|null $agenda_items
 * @property list<array<string, mixed>>|null $cta
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 */
#[Fillable(['slug', 'title', 'category', 'tag_label', 'summary', 'lead', 'body', 'agenda_items', 'closing_quote', 'cta', 'starts_at', 'ends_at', 'date_precision', 'location', 'is_recurring', 'card_media_id', 'hero_media_id', 'poster_media_id', 'is_featured', 'position', 'status', 'published_at', 'seo_title', 'seo_description', 'og_title', 'og_description', 'og_image_media_id'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory, HasSource, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'category' => EventCategory::class,
            'status' => PublicationStatus::class,
            'date_precision' => DatePrecision::class,
            'agenda_items' => 'array',
            'cta' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'published_at' => 'datetime',
            'is_recurring' => 'boolean',
            'is_featured' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function cardMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'card_media_id');
    }

    public function heroMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'hero_media_id');
    }

    public function posterMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'poster_media_id');
    }

    public function ogImage(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_image_media_id');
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
