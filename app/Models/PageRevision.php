<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\PageRevisionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modèle PageRevision (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['page_id', 'snapshot', 'summary', 'created_by'])]
class PageRevision extends Model
{
    /** @use HasFactory<PageRevisionFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
        ];
    }

    public const UPDATED_AT = null;

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
