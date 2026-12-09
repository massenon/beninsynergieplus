<?php

declare(strict_types=1);

namespace App\Services\Seo;

/**
 * Contrôles éditoriaux SEO (SRS-SEO-01 et -02) : longueur du titre (30 à 60) et de la description (70 à 160), unicité de
 * la description. Ce sont des AVERTISSEMENTS affichés à l'enregistrement, jamais des blocages.
 */
final class SeoAudit
{
    public const TITLE = [30, 60];

    public const DESCRIPTION = [70, 160];

    /**
     * @param  list<string>  $otherDescriptions  descriptions des autres entités (pour l'unicité)
     * @return list<string>
     */
    public static function warnings(string $title, string $description, array $otherDescriptions = []): array
    {
        $out = [];
        $t = mb_strlen($title);
        if ($t < self::TITLE[0] || $t > self::TITLE[1]) {
            $out[] = "Titre de {$t} caractères (recommandé : ".self::TITLE[0].' à '.self::TITLE[1].').';
        }
        $d = mb_strlen($description);
        if ($d === 0) {
            $out[] = 'Description absente.';
        } elseif ($d < self::DESCRIPTION[0] || $d > self::DESCRIPTION[1]) {
            $out[] = "Description de {$d} caractères (recommandé : ".self::DESCRIPTION[0].' à '.self::DESCRIPTION[1].').';
        }
        if ($d > 0 && in_array(mb_strtolower(trim($description)), array_map(fn (string $o): string => mb_strtolower(trim($o)), $otherDescriptions), true)) {
            $out[] = 'Cette description est identique à celle d’une autre page.';
        }

        return $out;
    }
}
