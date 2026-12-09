<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSource;
use App\Models\Concerns\LogsChanges;
use App\Services\Seo\RedirectResolver;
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

    /** Validation à l'enregistrement (SRS-SEO-12) : départ normalisé (minuscules, sans barre finale), statut autorisé, pas de boucle. */
    protected static function booted(): void
    {
        static::saving(function (Redirect $redirect): void {
            $redirect->from_path = RedirectResolver::normalize((string) $redirect->from_path);
            RedirectResolver::assertValid($redirect->from_path, (string) $redirect->to_path, (int) $redirect->status_code, $redirect->id);
        });
    }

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
