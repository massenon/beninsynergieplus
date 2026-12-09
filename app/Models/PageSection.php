<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\SectionType;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\PageSectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Modèle PageSection (voir docs/BASE_DE_DONNEES.md).
 *
 * @property SectionType $type
 * @property array<string, mixed> $data
 * @property bool $is_visible
 */
#[Fillable(['page_id', 'type', 'anchor', 'variant', 'position', 'is_visible', 'data'])]
class PageSection extends Model
{
    /** @use HasFactory<PageSectionFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'type' => SectionType::class,
            'is_visible' => 'boolean',
            'data' => 'array',
            'position' => 'integer',
            'edited_at' => 'datetime',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /** @param  Builder<static>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }
}
