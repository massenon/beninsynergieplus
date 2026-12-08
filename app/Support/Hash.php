<?php

namespace App\Support;

/** Empreintes HMAC avec une clé distincte de APP_KEY (SRS-SEC-21/22). */
final class Hash
{
    private static function key(): string
    {
        return (string) (config('besyp.hash_key') ?: config('app.key'));
    }

    public static function email(string $email): string
    {
        return hash_hmac('sha256', mb_strtolower(trim($email)), self::key());
    }

    /** Empreinte tronquée de l'IP avec sel journalier : pas de suivi inter-jours. */
    public static function ip(?string $ip): string
    {
        return substr(hash_hmac('sha256', (string) $ip, self::key().now()->toDateString()), 0, 32);
    }
}
