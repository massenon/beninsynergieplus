<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\CookieCategory;
use App\Enums\StorageType;
use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\CookieDefinitionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Modèle CookieDefinition (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['name', 'purpose', 'storage_type', 'category', 'duration', 'provider', 'is_active', 'position'])]
class CookieDefinition extends Model
{
    /** @use HasFactory<CookieDefinitionFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'storage_type' => StorageType::class,
            'category' => CookieCategory::class,
            'is_active' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }
}
