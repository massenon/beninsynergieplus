<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Précharge l'image du LCP (phase 9, tâche 9.3) : la première `<img fetchpriority="high">` du contenu devient un
 * `<link rel="preload" as="image">` du `<head>`, avec le même `srcset` et les mêmes `sizes` (le navigateur choisit le même fichier).
 * Aucune image du contenu n'est modifiée ; sans image prioritaire, rien n'est émis.
 *
 * @param  list<array{tag: string, html: string}>  $sections
 */
final class LcpPreload
{
    /** @param list<array{tag: string, html: string}> $sections */
    public static function tag(array $sections): string
    {
        foreach ($sections as $section) {
            if (preg_match('~<img\b[^>]*\bfetchpriority="high"[^>]*>~i', $section['html'], $m) !== 1) {
                continue;
            }
            $src = self::attr($m[0], 'src');
            if ($src === null) {
                return '';
            }
            $out = '<link rel="preload" as="image" fetchpriority="high" href="'.e($src).'"';
            foreach (['srcset' => 'imagesrcset', 'sizes' => 'imagesizes'] as $from => $to) {
                if (($v = self::attr($m[0], $from)) !== null) {
                    $out .= ' '.$to.'="'.e($v).'"';
                }
            }

            return $out.'>';
        }

        return '';
    }

    private static function attr(string $tag, string $name): ?string
    {
        return preg_match('~\s'.$name.'="([^"]*)"~i', $tag, $m) === 1 ? html_entity_decode($m[1], ENT_QUOTES) : null;
    }
}
