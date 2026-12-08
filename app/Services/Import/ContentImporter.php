<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\Concerns\HasSource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Écriture idempotente d'un enregistrement issu du site statique (BASE_DE_DONNEES §7.2) :
 * - absent : créé ; présent et jamais édité à la main : mis à jour si l'empreinte a changé ;
 * - présent et édité (edited_at renseigné) : IGNORÉ et signalé, sauf --force ;
 * - même empreinte : inchangé ;
 * - les chiffres officiels (OfficialFigures) sont appliqués avant l'empreinte. Les suppressions du statique ne suppriment rien (rapport « orphelins »).
 */
final class ContentImporter
{
    public bool $force = false;

    public function __construct(public readonly ImportReport $report = new ImportReport) {}

    /**
     * @param  class-string<Model>  $model
     * @param  array<string, mixed>  $row  enregistrement JSON (porte `source_key`, sert de base à l'empreinte)
     * @param  array<string, mixed>  $attributes  colonnes à écrire
     * @return array{0: string, 1: Model} [résultat, modèle]
     */
    public function upsert(string $model, array $row, array $attributes): array
    {
        $row = OfficialFigures::apply($row);
        $attributes = OfficialFigures::apply($attributes);
        $key = (string) $row['source_key'];
        $hash = self::hash($row);
        $label = (new $model)->getTable();

        $query = $model::query();
        if (in_array(SoftDeletes::class, class_uses_recursive($model), true)) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }
        /** @var Model|null $existing */
        $existing = $query->where('source_key', $key)->first();

        return HasSource::importing(function () use ($model, $key, $hash, $label, $attributes, $existing): array {
            if ($existing === null) {
                $new = new $model;
                $new->forceFill($attributes + ['source_key' => $key, 'source_hash' => $hash])->save();
                $this->report->count($label, 'created');

                return ['created', $new];
            }

            if ($existing->getAttribute('source_hash') === $hash) {
                $this->report->count($label, 'unchanged');

                return ['unchanged', $existing];
            }

            if ($existing->getAttribute('edited_at') !== null && ! $this->force) {
                $this->report->count($label, 'ignored');
                $this->report->ignored[] = "{$label}:{$key}";

                return ['ignored', $existing];
            }

            $existing->forceFill($attributes + ['source_hash' => $hash] + ($this->force ? ['edited_at' => null] : []))->save();
            $this->report->count($label, 'updated');

            return ['updated', $existing];
        });
    }

    /** @param  array<string, mixed>  $row */
    public static function hash(array $row): string
    {
        return hash('sha256', (string) json_encode(self::sorted($row), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function sorted(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(self::sorted(...), $value);
    }

    /**
     * Enregistre les orphelins : fiches importées dont la clé n'est plus dans les données (rien n'est supprimé).
     *
     * @param  class-string<Model>  $model
     * @param  list<string>  $keys
     */
    public function orphans(string $model, array $keys, string $prefix = ''): void
    {
        $query = $model::query()->whereNotNull('source_key');
        if ($prefix !== '') {
            $query->where('source_key', 'like', $prefix.'%');
        }
        foreach ($query->pluck('source_key') as $existing) {
            if (! in_array($existing, $keys, true)) {
                $this->report->orphans[] = (new $model)->getTable().':'.$existing;
            }
        }
    }
}
