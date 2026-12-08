<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\InternalNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Modèle InternalNote (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['notable_type', 'notable_id', 'user_id', 'body'])]
class InternalNote extends Model
{
    /** @use HasFactory<InternalNoteFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'body' => 'encrypted',
        ];
    }

    public const UPDATED_AT = null;

    public function notable(): MorphTo
    {
        return $this->morphTo();
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
