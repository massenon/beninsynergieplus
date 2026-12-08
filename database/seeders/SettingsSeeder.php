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
    }
}
