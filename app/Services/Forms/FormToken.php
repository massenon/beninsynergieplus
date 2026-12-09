<?php

declare(strict_types=1);

namespace App\Services\Forms;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Jeton de formulaire signé (ADR-46) : remplace session et CSRF pour le site public, qui n'a aucun cookie (D-09).
 * Format `formulaire.émis.nonce.signature` (HMAC-SHA256, clé distincte de APP_KEY). Il est :
 *  - lié au formulaire (un jeton de contact ne vaut pas pour un don) ;
 *  - limité dans le temps (`besyp.forms.token_ttl_minutes`) ;
 *  - à usage unique : le résultat d'un envoi réussi est mémorisé sous le nonce, un second envoi (double clic,
 *    rechargement) renvoie au même résultat sans créer de seconde fiche (jeton d'unicité).
 */
final class FormToken
{
    public const VALID = 'valid';

    public const EXPIRED = 'expired';

    public const INVALID = 'invalid';

    public static function issue(string $form): string
    {
        $payload = $form.'.'.now()->getTimestamp().'.'.Str::lower(Str::random(20));

        return $payload.'.'.self::sign($payload);
    }

    /** @return array{0: string, 1: string|null} statut et nonce */
    public static function inspect(?string $token, string $form): array
    {
        $parts = explode('.', (string) $token);
        if (count($parts) !== 4) {
            return [self::INVALID, null];
        }
        [$name, $issued, $nonce, $signature] = $parts;
        if ($name !== $form || ! ctype_digit($issued) || ! hash_equals(self::sign("$name.$issued.$nonce"), $signature)) {
            return [self::INVALID, null];
        }
        if (now()->getTimestamp() - (int) $issued > (int) config('besyp.forms.token_ttl_minutes') * 60) {
            return [self::EXPIRED, $nonce];
        }

        return [self::VALID, $nonce];
    }

    /** Adresse de résultat mémorisée pour ce jeton (envoi déjà traité), ou null. */
    public static function done(string $nonce): ?string
    {
        $url = Cache::get('form-done:'.$nonce);

        return is_string($url) ? $url : null;
    }

    public static function complete(string $nonce, string $url): void
    {
        Cache::put('form-done:'.$nonce, $url, now()->addDay());
    }

    private static function sign(string $payload): string
    {
        return hash_hmac('sha256', $payload, 'form-token|'.(config('besyp.hash_key') ?: config('app.key')));
    }
}
