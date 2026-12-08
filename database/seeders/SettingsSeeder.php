<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/**
 * Réglages par défaut (config('besyp.defaults')). N'écrase JAMAIS une valeur déjà modifiée dans le tableau de bord.
 * Chiffres officiels validés le 2026-12-08 : 50 associations, création en 2010 (docs/DECISIONS.md, D-10).
 */
class SettingsSeeder extends Seeder
{
    private const META = [
        'stats.members_count' => ['Membres engagés', false],
        'stats.associations_count' => ['Associations affiliées (chiffre officiel : 50)', false],
        'stats.founded_year' => ["Année de création du réseau (officielle : 2010 ; pilote les années d'actions)", false],
        'stats.partners_count' => ['Partenaires stratégiques', false],
        'contact.email' => ['E-mail de contact', false],
        'contact.phone_1' => ['Téléphone 1', false],
        'contact.phone_2' => ['Téléphone 2', false],
    ];

    public function run(): void
    {
        foreach (config('besyp.defaults') as $key => $value) {
            [$label, $open] = self::META[$key] ?? [$key, false];
            Setting::query()->firstOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => explode('.', $key)[0], 'label' => $label, 'is_open_question' => $open],
            );
        }

        $this->importStaticSettings();
    }

    /** Réglages issus du site statique (JSON extrait) : créés s'ils n'existent pas, jamais écrasés. */
    private function importStaticSettings(): void
    {
        $path = rtrim((string) config('besyp.content_data_path'), '/').'/settings.json';
        if (! is_file($path)) {
            return;
        }
        foreach ((array) json_decode((string) file_get_contents($path), true) as $row) {
            Setting::query()->firstOrCreate(
                ['key' => $row['key']],
                ['value' => $row['value'], 'group' => $row['group'], 'label' => $row['label'], 'type' => $row['type'], 'is_public' => $row['is_public'], 'is_open_question' => $row['is_open_question']],
            );
        }
    }
}
