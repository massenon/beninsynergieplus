<?php

declare(strict_types=1);

namespace App\Services\Content;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\Models\Activity;

/** Requête du journal d'activité partagée par l'écran et l'export CSV (mêmes filtres, mêmes résultats). */
final class ActivityQuery
{
    /**
     * @param  array{log?: string, event?: string, from?: string, to?: string, q?: string}  $f
     * @return Builder<Activity>
     */
    public static function build(array $f): Builder
    {
        $q = Activity::query()->with(['causer', 'subject' => fn ($m) => $m->withoutGlobalScopes()])->latest('id');
        if (filled($f['log'] ?? null)) {
            $q->where('log_name', $f['log']);
        }
        if (filled($f['event'] ?? null)) {
            $q->where('event', $f['event']);
        }
        if (filled($f['from'] ?? null) && strtotime((string) $f['from']) !== false) {
            $q->where('created_at', '>=', Carbon::parse($f['from'], config('app.timezone'))->startOfDay()->utc());
        }
        if (filled($f['to'] ?? null) && strtotime((string) $f['to']) !== false) {
            $q->where('created_at', '<=', Carbon::parse($f['to'], config('app.timezone'))->endOfDay()->utc());
        }
        if (filled($f['q'] ?? null)) {
            $q->where('description', 'like', '%'.addcslashes((string) $f['q'], '%_\\').'%');
        }

        return $q;
    }

    /** Noms des champs modifiés (jamais les valeurs, qui pourraient contenir des données personnelles). @return list<string> */
    public static function fields(Activity $a): array
    {
        $attrs = (array) ($a->properties['attributes'] ?? []);
        $keys = array_keys($attrs);
        foreach (['changements', 'reglages'] as $extra) {
            $value = (array) ($a->properties[$extra] ?? []);
            $keys = array_merge($keys, array_is_list($value) ? array_map('strval', $value) : array_keys($value));
        }

        return array_values(array_unique(array_map('strval', $keys)));
    }

    public static function subject(Activity $a): string
    {
        return $a->subject_type ? class_basename($a->subject_type).' #'.$a->subject_id : '—';
    }
}
