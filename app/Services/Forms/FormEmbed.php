<?php

declare(strict_types=1);

namespace App\Services\Forms;

/** Remplace, au rendu, le formulaire provisoire par e-mail (`data-mailto`) du contenu importé par le vrai formulaire enregistré (phase 6). */
final class FormEmbed
{
    public static function apply(string $html): string
    {
        if (! str_contains($html, '<form')) {
            return $html;
        }

        return (string) preg_replace_callback('~<form\b[^>]*data-mailto[^>]*>.*?</form>~s', function (array $m): string {
            $name = str_contains($m[0], 'name="Montant"') ? 'forms.donation' : 'forms.membership';

            return view('components.'.$name)->render();
        }, $html);
    }
}
