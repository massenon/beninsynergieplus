<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\RedirectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Modèle Redirect (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['from_path', 'to_path', 'status_code', 'is_active', 'hits', 'last_hit_at'])]
class Redirect extends Model
{
    /** @use HasFactory<RedirectFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'status_code' => 'integer',
            'last_hit_at' => 'datetime',
            'edited_at' => 'datetime',
        ];
    }
}
