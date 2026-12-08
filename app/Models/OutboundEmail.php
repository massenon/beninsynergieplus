<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\OutboundEmailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** Modèle OutboundEmail (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['mailable_type', 'mailable_id', 'subject', 'body', 'sent_by', 'sent_at', 'status'])]
class OutboundEmail extends Model
{
    /** @use HasFactory<OutboundEmailFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'body' => 'encrypted',
            'sent_at' => 'datetime',
        ];
    }

    public function mailable(): MorphTo
    {
        return $this->morphTo();
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
