<?php

declare(strict_types=1);

namespace App\Support;

/** Typographie française (plan 4.7) : espace insécable avant « : ; ? ! » et à l'intérieur des guillemets français. */
final class Typography
{
    /** Retourne du HTML sûr (le texte est échappé). */
    public static function fr(string $text): string
    {
        $text = e($text);
        $text = (string) preg_replace('/ ([:;?!»])/u', '&nbsp;$1', $text);

        return (string) preg_replace('/(«) /u', '$1&nbsp;', $text);
    }
}
