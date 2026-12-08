<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProgramKind;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\ProgramFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Modèle Program (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['kind', 'slug', 'anchor', 'title', 'subtitle', 'summary', 'body', 'items', 'icon', 'media_id', 'cta_label', 'cta_url', 'cta_style', 'position', 'is_visible'])]
class Program extends Model
{
    /** @use HasFactory<ProgramFactory> */
    use HasFactory, HasSource, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'kind' => ProgramKind::class,
            'items' => 'array',
            'is_visible' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    public function pillars(): HasMany
    {
        return $this->hasMany(ProgramPillar::class, 'program_id')->orderBy('position');
    }

    /** @param  Builder<static>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }
}
