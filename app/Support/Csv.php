<?php

declare(strict_types=1);

namespace App\Support;

/** Écriture CSV sûre : UTF-8 avec BOM, séparateur « ; », cellules neutralisées contre l'injection de formules (tableur). */
final class Csv
{
    /** Neutralise une cellule qui commencerait par un caractère de formule (=, +, -, @, tabulation, retour chariot). */
    public static function cell(mixed $value): string
    {
        $value = is_scalar($value) || $value === null ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
        $value = (string) $value;

        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$value : $value;
    }

    /**
     * @param  resource  $out
     * @param  list<mixed>  $row
     */
    public static function put($out, array $row): void
    {
        fputcsv($out, array_map(self::cell(...), $row), ';');
    }

    /** @param  resource  $out */
    public static function bom($out): void
    {
        fwrite($out, "\xEF\xBB\xBF");
    }
}
