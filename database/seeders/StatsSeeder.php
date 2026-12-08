<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Setting;
use App\Models\Stat;

/**
 * Chiffres par page (comme aujourd'hui). Chiffres OFFICIELS du 2026-12-08 (AN-01 close) : 50 associations,
 * création en 2010 ; les « années d'action » ne sont pas stockées en dur mais calculées depuis l'année de création.
 */
class StatsSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('stats.json');
        foreach ($rows as $row) {
            $row['computed_from'] = match ($row['key']) {
                'associations' => 'stats.associations_count',
                'years', 'founded' => 'stats.founded_year',
                'members' => 'stats.members_count',
                'partners' => 'stats.partners_count',
                default => null,
            };
            if ($row['computed_from'] !== null) {
                $official = (int) Setting::get($row['computed_from']);
                $row['value'] = $row['key'] === 'years' ? Setting::yearsOfExistence() : $official;
            }
            unset($row['displayed']);
            $this->importer()->upsert(Stat::class, $row, $this->only($row, ['key', 'scope', 'label', 'value', 'suffix', 'computed_from', 'position', 'is_visible']));
        }
        $this->importer()->orphans(Stat::class, array_column($rows, 'source_key'));
    }
}
