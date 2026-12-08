<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\ImportMode;
use Illuminate\Database\Eloquent\Builder;

/**
 * Colonnes d'import (`source_key`, `source_hash`, `edited_at`) : permettent des seeders idempotents qui
 * ne réécrasent jamais le travail d'un éditeur (BASE_DE_DONNEES §7.2).
 *
 * `edited_at` est renseigné à la première modification manuelle (observateur ci-dessous) ;
 * l'import le désactive le temps de ses écritures avec `HasSource::importing()`.
 */
trait HasSource
{
    /** Colonnes dont la modification n'est pas une édition de contenu. */
    private const NON_CONTENT = ['source_key', 'source_hash', 'edited_at', 'updated_at', 'updated_by', 'deleted_at'];

    public static function bootHasSource(): void
    {
        static::updating(function ($model): void {
            if (ImportMode::active() || $model->getAttribute('edited_at') !== null || $model->getAttribute('source_key') === null) {
                return;
            }

            if (array_diff(array_keys($model->getDirty()), self::NON_CONTENT) !== []) {
                $model->setAttribute('edited_at', now());
            }
        });
    }

    /** Exécute l'import sans marquer les fiches comme éditées à la main. */
    public static function importing(callable $callback): mixed
    {
        return ImportMode::run($callback);
    }

    public function isEditedByHand(): bool
    {
        return $this->getAttribute('edited_at') !== null;
    }

    /** @param  Builder<static>  $query */
    public function scopeImported(Builder $query): void
    {
        $query->whereNotNull('source_key');
    }
}
