<?php

namespace App\Support;

/** Description lisible d'un appareil et empreinte stable (navigateur + système), sans IP ni identifiant. */
final class Device
{
    public static function browser(?string $ua): string
    {
        $ua = (string) $ua;

        return match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') || str_contains($ua, 'CriOS/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Navigateur inconnu',
        };
    }

    public static function system(?string $ua): string
    {
        $ua = (string) $ua;

        return match (true) {
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Mac OS X') || str_contains($ua, 'Macintosh') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'système inconnu',
        };
    }

    public static function label(?string $ua): string
    {
        return self::browser($ua).' sur '.self::system($ua);
    }

    public static function fingerprint(int $userId, ?string $ua): string
    {
        return hash_hmac('sha256', $userId.'|'.self::browser($ua).'|'.self::system($ua), (string) (config('besyp.hash_key') ?: config('app.key')));
    }

    /** Adresse IP tronquée pour l'affichage (IPv4 : 2 derniers octets masqués ; IPv6 : 5 derniers groupes). */
    public static function maskIp(?string $ip): string
    {
        $ip = (string) $ip;
        if ($ip === '') {
            return 'inconnue';
        }
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $p = explode('.', $ip);

            return $p[0].'.'.$p[1].'.•.•';
        }
        $p = explode(':', $ip);

        return implode(':', array_slice($p, 0, 3)).':•:•:•';
    }
}
