<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LegalVersionStatus;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\LegalDocumentVersionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Modèle LegalDocumentVersion (voir docs/BASE_DE_DONNEES.md).
 *
 * @property Carbon|null $effective_at
 */
#[Fillable(['legal_document_id', 'version', 'body', 'status', 'effective_at', 'published_at', 'change_note', 'validated_by_label', 'validated_at', 'created_by'])]
class LegalDocumentVersion extends Model
{
    /** @use HasFactory<LegalDocumentVersionFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'status' => LegalVersionStatus::class,
            'effective_at' => 'date',
            'published_at' => 'datetime',
            'validated_at' => 'date',
            'edited_at' => 'datetime',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(LegalDocument::class, 'legal_document_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
