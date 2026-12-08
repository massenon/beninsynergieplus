<?php

declare(strict_types=1);

namespace App\Enums;

/** Finalité d'un consentement. */
enum ConsentPurpose: string
{
    case Processing = 'processing';
    case Newsletter = 'newsletter';
    case FollowUp = 'follow_up';

    public function label(): string
    {
        return match ($this) {
            self::Processing => 'Traitement des données',
            self::Newsletter => "Lettre d'information",
            self::FollowUp => 'Suivi',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
