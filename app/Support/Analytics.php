<?php

namespace App\Support;

/**
 * Abstraction de la mesure d'audience (D-04, ADR-09). Aucun outil n'est choisi : `provider = none` par défaut.
 * Le script n'est JAMAIS rendu dans le HTML : le bandeau de cookies le charge après « Tout accepter ».
 * Fournisseurs prévus : matomo (auto-hébergé unique, recommandé), plausible, umami.
 */
final class Analytics
{
    public const PROVIDERS = ['none', 'matomo', 'plausible', 'umami'];

    public static function provider(): string
    {
        $p = (string) config('besyp.analytics.provider', 'none');

        return in_array($p, self::PROVIDERS, true) ? $p : 'none';
    }

    public static function enabled(): bool
    {
        return (bool) config('besyp.analytics.enabled') && self::scriptUrl() !== null && self::provider() !== 'none';
    }

    /** URL du script de suivi, ou null si l'outil n'est pas configuré. Doit être en HTTPS. */
    public static function scriptUrl(): ?string
    {
        $explicit = config('besyp.analytics.script_url');
        $base = rtrim((string) config('besyp.analytics.base_url'), '/');

        $url = match (self::provider()) {
            'none' => null,
            'matomo' => $explicit ?: ($base !== '' ? $base.'/matomo.js' : null),
            'plausible' => $explicit ?: ($base !== '' ? $base.'/js/script.js' : 'https://plausible.io/js/script.js'),
            'umami' => $explicit ?: ($base !== '' ? $base.'/script.js' : null),
            default => null,
        };

        return is_string($url) && str_starts_with($url, 'https://') ? $url : null;
    }

    /** Identifiant du site transmis au script (data-site) ; vide si non requis. */
    public static function siteId(): string
    {
        return (string) config('besyp.analytics.site_id');
    }

    /** Origine (schéma + hôte) à autoriser dans la CSP, ou chaîne vide. */
    public static function origin(): string
    {
        $url = self::enabled() ? self::scriptUrl() : null;

        return $url ? parse_url($url, PHP_URL_SCHEME).'://'.parse_url($url, PHP_URL_HOST) : '';
    }
}
