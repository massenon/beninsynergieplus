<?php

declare(strict_types=1);

namespace App\Enums;

/** Motif d'un message de contact (à valider : Q-08). */
enum ContactSubject: string
{
    case General = 'general';
    case Testimony = 'testimony';
    case Partnership = 'partnership';
    case Press = 'press';
    case Donation = 'donation';
    case Membership = 'membership';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Question générale',
            self::Testimony => 'Témoignage',
            self::Partnership => 'Partenariat',
            self::Press => 'Presse',
            self::Donation => 'Don',
            self::Membership => 'Adhésion',
            self::Other => 'Autre',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
