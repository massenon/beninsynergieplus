<?php

namespace App\Support;

/** Masquage des données personnelles pour les rôles sans `members.view_pii`. */
final class Mask
{
    public static function email(?string $email): string
    {
        if (! $email || ! str_contains($email, '@')) {
            return '';
        }
        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 1).str_repeat('•', max(2, mb_strlen($local) - 1)).'@'.$domain;
    }

    public static function phone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        return $digits === '' ? '' : str_repeat('•', max(0, strlen($digits) - 2)).substr($digits, -2);
    }
}
