<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PartnerCategory;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\PartnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Modèle Partner (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['name', 'category', 'logo_media_id', 'url', 'position', 'is_visible'])]
class Partner extends Model
{
    /** @use HasFactory<PartnerFactory> */
    use HasFactory, HasSource, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'category' => PartnerCategory::class,
            'is_visible' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    /** @param  Builder<static>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }
}
