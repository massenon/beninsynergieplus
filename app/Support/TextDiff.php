<?php

declare(strict_types=1);

namespace App\Support;

/** Comparaison de deux versions d'un texte légal : blocs (paragraphes, titres, éléments de liste) alignés par plus longue sous-suite commune. */
final class TextDiff
{
    /** @return list<string> blocs de texte brut */
    public static function blocks(string $html): array
    {
        $html = (string) preg_replace('~</(p|h[1-6]|li|tr|blockquote|table|ul|ol)>~i', "$0\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);
        $blocks = array_map(fn (string $l): string => trim((string) preg_replace('~\s+~u', ' ', $l)), explode("\n", $text));

        return array_values(array_filter($blocks, fn (string $l): bool => $l !== ''));
    }

    /**
     * @return list<array{type: 'same'|'add'|'del', text: string}>
     */
    public static function diff(string $oldHtml, string $newHtml): array
    {
        $a = self::blocks($oldHtml);
        $b = self::blocks($newHtml);
        $n = count($a);
        $m = count($b);
        $lcs = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lcs[$i][$j] = $a[$i] === $b[$j] ? $lcs[$i + 1][$j + 1] + 1 : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }
        $out = [];
        $i = $j = 0;
        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $out[] = ['type' => 'same', 'text' => $a[$i]];
                $i++;
                $j++;
            } elseif ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
                $out[] = ['type' => 'del', 'text' => $a[$i++]];
            } else {
                $out[] = ['type' => 'add', 'text' => $b[$j++]];
            }
        }
        while ($i < $n) {
            $out[] = ['type' => 'del', 'text' => $a[$i++]];
        }
        while ($j < $m) {
            $out[] = ['type' => 'add', 'text' => $b[$j++]];
        }

        return $out;
    }
}
