<?php

declare(strict_types=1);

namespace App\Services\Import;

use App\Models\Setting;

/**
 * Chiffres officiels du 2026-12-08 (D-13) appliqués AU MOMENT DE L'IMPORT, jamais dans les JSON versionnés :
 * ceux-ci restent le reflet fidèle du site statique (le mode `--check` et la comparaison de texte en dépendent).
 * Le site statique se contredit (« 20 associations », « 14+ années ») ; la base reçoit les valeurs officielles.
 * Une fiche déjà éditée à la main n'est jamais touchée (règle `edited_at` de ContentImporter).
 */
final class OfficialFigures
{
    public const ASSOCIATIONS = 50;

    /**
     * Applique la correction récursivement aux chaînes d'une valeur (tableaux, JSON décodé).
     */
    public static function apply(mixed $value): mixed
    {
        if (is_string($value)) {
            return self::text($value);
        }
        if (is_array($value)) {
            return array_map(self::apply(...), $value);
        }

        return $value;
    }

    public static function text(string $text): string
    {
        $text = (string) preg_replace('/(?<!\d)20 associations/u', self::ASSOCIATIONS.' associations', $text);

        // « 14+ » devant « Années d'Actions » (texte brut ou balisage <strong>14+</strong><span>…) : années calculées.
        return (string) preg_replace('/(?<!\d)14\+(<\/strong><span>|\s*)(?=Ann[ée]es)/u', Setting::yearsOfExistence().'+$1', $text);
    }
}
