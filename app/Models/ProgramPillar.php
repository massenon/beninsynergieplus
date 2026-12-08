<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\ProgramPillarFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Modèle ProgramPillar (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['program_id', 'position', 'title', 'text'])]
class ProgramPillar extends Model
{
    /** @use HasFactory<ProgramPillarFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'edited_at' => 'datetime',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'program_id');
    }
}
