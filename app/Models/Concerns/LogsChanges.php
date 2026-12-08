<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Journal d'activité par modèle (spatie/laravel-activitylog). Les modèles de données personnelles
 * redéfinissent `loggedColumns()` : seules des clés non personnelles sont journalisées.
 */
trait LogsChanges
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        $options = LogOptions::defaults()
            ->useLogName('content')
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();

        $columns = $this->loggedColumns();

        return $columns === ['*'] ? $options->logFillable() : $options->logOnly($columns);
    }

    /** @return list<string> */
    protected function loggedColumns(): array
    {
        return ['*'];
    }
}
