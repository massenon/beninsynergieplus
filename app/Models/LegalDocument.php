<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\LegalDocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Modèle LegalDocument (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['key', 'slug', 'title', 'h1', 'description', 'published_version_id'])]
class LegalDocument extends Model
{
    /** @use HasFactory<LegalDocumentFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
        ];
    }

    public function versions(): HasMany
    {
        return $this->hasMany(LegalDocumentVersion::class, 'legal_document_id')->orderBy('version');
    }

    /** @return BelongsTo<LegalDocumentVersion, $this> */
    public function publishedVersion(): BelongsTo
    {
        return $this->belongsTo(LegalDocumentVersion::class, 'published_version_id');
    }
}
