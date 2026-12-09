<?php

declare(strict_types=1);

namespace App\Services\Legal;

use App\Models\CookieDefinition;

/**
 * Rend le corps public d'un document légal. Pour la politique de cookies, le tableau `ck-table` est REGÉNÉRÉ depuis l'inventaire
 * (`cookie_definitions` actives) : l'inventaire de l'administration et la politique publiée ne peuvent donc pas diverger (LEG-AC-03).
 * Avec l'inventaire initial, le balisage produit est identique à celui du texte importé.
 */
final class LegalBody
{
    public static function render(string $html, string $key): string
    {
        if ($key !== 'cookies' || ! str_contains($html, 'class="ck-table"')) {
            return $html;
        }
        $rows = '';
        foreach (CookieDefinition::query()->where('is_active', true)->orderBy('position')->orderBy('id')->get() as $c) {
            $rows .= '<tr><td><code>'.e($c->name).'</code></td><td>'.e($c->purpose).'</td><td>'.e(self::type($c)).'</td><td>'.e($c->duration).'</td></tr> ';
        }
        $table = '<table class="ck-table"> <thead><tr><th>Nom</th><th>Finalité</th><th>Type</th><th>Durée</th></tr></thead> <tbody> '.$rows.'</tbody> </table>';

        return (string) preg_replace('~<table class="ck-table">.*?</table>~s', addcslashes($table, '\\$'), $html, 1);
    }

    private static function type(CookieDefinition $c): string
    {
        $storage = match ($c->storage_type->value) {
            'local_storage' => 'Stockage local du navigateur', 'session_storage' => 'Stockage de session du navigateur', default => 'Cookie'
        };

        return $storage.($c->category->value === 'necessary' ? ' (strictement nécessaire)' : ' (optionnel, avec votre accord)');
    }
}
