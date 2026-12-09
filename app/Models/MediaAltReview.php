<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AltReviewStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Proposition de texte alternatif d'un média, en attente de revue (voir la migration `media_alt_reviews`).
 *
 * @property AltReviewStatus $status
 * @property string $proposed_alt
 * @property string $proposed_title
 * @property string $source_key
 * @property int $media_id
 */
#[Fillable(['media_id', 'source_key', 'proposed_alt', 'proposed_title', 'note', 'status', 'final_alt', 'final_title', 'reviewed_by', 'reviewed_at'])]
class MediaAltReview extends Model
{
    protected function casts(): array
    {
        return ['status' => AltReviewStatus::class, 'reviewed_at' => 'datetime'];
    }

    /** @return BelongsTo<Media, $this> */
    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
