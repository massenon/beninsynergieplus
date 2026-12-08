<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use Database\Factories\StatFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/** Modèle Stat (voir docs/BASE_DE_DONNEES.md). */
#[Fillable(['key', 'label', 'value', 'suffix', 'icon', 'scope', 'computed_from', 'position', 'is_visible'])]
class Stat extends Model
{
    /** @use HasFactory<StatFactory> */
    use HasFactory, HasSource, LogsChanges;

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'is_visible' => 'boolean',
            'edited_at' => 'datetime',
        ];
    }

    /** Valeur à afficher : une statistique liée à un réglage officiel en dérive (les années d'action sont calculées). */
    public function displayValue(): int
    {
        if ($this->computed_from === null) {
            return $this->value;
        }

        return $this->key === 'years' ? Setting::yearsOfExistence() : (int) Setting::get($this->computed_from, $this->value);
    }

    /** @param  Builder<static>  $query */
    public function scopeVisible(Builder $query): void
    {
        $query->where('is_visible', true);
    }
}
