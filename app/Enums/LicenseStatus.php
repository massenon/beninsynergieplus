<?php

declare(strict_types=1);

namespace App\Enums;

/** Statut de licence d'un média. */
enum LicenseStatus: string
{
    case Verified = 'verified';
    case ToCheck = 'to_check';
    case Reserved = 'reserved';

    public function label(): string
    {
        return match ($this) {
            self::Verified => 'Vérifiée',
            self::ToCheck => 'À vérifier',
            self::Reserved => 'Réservée',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
