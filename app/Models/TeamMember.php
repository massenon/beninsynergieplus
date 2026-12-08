<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\TeamMemberFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Modèle TeamMember (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['display_name', 'role_title', 'photo_media_id', 'bio', 'caption_in_image', 'consent_obtained_at', 'position', 'is_low', 'is_visible'])]
class TeamMember extends Model
{
    /** @use HasFactory<TeamMemberFactory> */
    use HasFactory, HasSource, LogsChanges, SoftDeletes;

    protected function casts(): array
    {
        return [
            'caption_in_image' => 'boolean',
            'is_low' => 'boolean',
            'is_visible' => 'boolean',
            'consent_obtained_at' => 'date',
            'edited_at' => 'datetime',
        ];
    }

    /** Publication des portraits : le consentement de la personne doit être enregistré (BASE_DE_DONNEES §3.2). */
    public function canBePublished(): bool
    {
        return $this->consent_obtained_at !== null;
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'photo_media_id');
    }

    /** @param  Builder<static>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }
}
