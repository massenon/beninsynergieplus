<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Setting;

/**
 * Jetons des chiffres officiels dans les contenus importés (ADR-31 amendé) : le texte stocké contient `[[associations]]`,
 * `[[years]]`… et le rendu public les remplace par les réglages courants (Paramètres > Chiffres officiels).
 * Ainsi une modification dans l'administration met à jour tous les textes sans réimport.
 */
final class Figures
{
    public const TOKENS = ['associations', 'years', 'founded', 'members', 'partners'];

    /** @return array<string, string> jeton complet => valeur */
    public static function values(): array
    {
        return [
            '[[associations]]' => (string) (int) Setting::get('stats.associations_count'),
            '[[years]]' => (string) Setting::yearsOfExistence(),
            '[[founded]]' => (string) (int) Setting::get('stats.founded_year'),
            '[[members]]' => number_format((int) Setting::get('stats.members_count'), 0, ',', "\u{00A0}"),
            '[[partners]]' => (string) (int) Setting::get('stats.partners_count'),
        ];
    }

    public static function inject(?string $text): ?string
    {
        if ($text === null || ! str_contains($text, '[[')) {
            return $text;
        }

        return strtr($text, self::values());
    }
}
