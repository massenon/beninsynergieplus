<?php

declare(strict_types=1);

namespace App\Services\Privacy;

use Illuminate\Database\Eloquent\Model;

/** Journal des lectures de fiches personnelles (FRS §25, COM-TBL-10) : qui, quand, quelle fiche. Jamais de valeur. */
final class PersonalAccess
{
    public static function viewed(Model $model): void
    {
        activity('personal-data')->performedOn($model)->causedBy(auth()->user())->event('viewed')->log('Fiche personnelle consultée');
    }

    public static function revealed(Model $model, string $what = 'coordonnées'): void
    {
        activity('personal-data')->performedOn($model)->causedBy(auth()->user())->event('revealed')->withProperties(['champs' => $what])->log('Coordonnées affichées en clair');
    }
}
