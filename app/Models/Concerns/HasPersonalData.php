<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Support\Hash;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Données personnelles : empreinte d'e-mail, référence, échéance de conservation et anonymisation.
 *
 * La durée de conservation vient de config('besyp.retention.*') ; `null` = illimitée (décision D-08) :
 * `retention_until` reste alors NULL et rien n'est purgé automatiquement.
 */
trait HasPersonalData
{
    /** @return list<string> colonnes chiffrées à vider lors de l'anonymisation */
    abstract protected function personalColumns(): array;

    protected function emailColumn(): string
    {
        return 'email';
    }

    protected function emailHashColumn(): string
    {
        return 'email_hash';
    }

    /** Préfixe de la référence publique (ex. « DON »), ou null si le modèle n'en a pas. */
    protected function referencePrefix(): ?string
    {
        return null;
    }

    /** Clé de config('besyp.retention') qui pilote la conservation, ou null. */
    protected function retentionKey(): ?string
    {
        return null;
    }

    protected function hasAnonymizedAt(): bool
    {
        return true;
    }

    public static function bootHasPersonalData(): void
    {
        static::saving(function ($model): void {
            $email = $model->getAttribute($model->emailColumn());
            $hash = $model->emailHashColumn();

            if (filled($email) && ($model->isDirty($model->emailColumn()) || blank($model->getAttribute($hash)))) {
                $model->setAttribute($hash, Hash::email((string) $email));
            }

            $prefix = $model->referencePrefix();
            if ($prefix !== null && blank($model->getAttribute('reference'))) {
                $model->setAttribute('reference', $model->makeReference($prefix));
            }
        });
    }

    /** Référence publique opaque, jamais séquentielle : PRÉFIXE-AAAA-NNNNNN (aléatoire, unique). */
    protected function makeReference(string $prefix): string
    {
        do {
            $reference = sprintf('%s-%d-%06d', $prefix, now()->year, random_int(0, 999999));
        } while (static::query()->withoutGlobalScopes()->where('reference', $reference)->exists());

        return $reference;
    }

    /** @param  Builder<static>  $query */
    public function scopeForEmail(Builder $query, string $email): void
    {
        $query->where($this->emailHashColumn(), Hash::email($email));
    }

    /** Échéance de conservation à partir d'une date de référence ; null si la durée est illimitée. */
    public function retentionDate(?Carbon $from = null): ?Carbon
    {
        $key = $this->retentionKey();
        $value = $key === null ? null : config("besyp.retention.{$key}");

        if ($value === null) {
            return null;
        }

        $from ??= now();

        return str_ends_with((string) $key, '_days') ? $from->copy()->addDays((int) $value) : $from->copy()->addMonths((int) $value);
    }

    public function refreshRetention(?Carbon $from = null): void
    {
        $this->setAttribute('retention_until', $this->retentionDate($from)?->toDateString());
    }

    public function isAnonymized(): bool
    {
        return $this->hasAnonymizedAt()
            ? $this->getAttribute('anonymized_at') !== null
            : str_ends_with((string) $this->getAttribute($this->emailColumn()), '@anonymise.invalid');
    }

    /** Vide les champs personnels ; conserve statut, intérêts et dates pour les statistiques. */
    public function anonymize(): void
    {
        $nullable = collect(Schema::getColumns($this->getTable()))->where('nullable', true)->pluck('name')->all();

        foreach ($this->personalColumns() as $column) {
            $this->setAttribute($column, match (true) {
                $column === $this->emailColumn() => 'anonymise-'.Str::lower(Str::random(12)).'@anonymise.invalid',
                in_array($column, $nullable, true) => null,
                default => '[anonymisé]',
            });
        }

        if ($this->hasAnonymizedAt()) {
            $this->setAttribute('anonymized_at', now());
        }

        $this->save();
    }
}
