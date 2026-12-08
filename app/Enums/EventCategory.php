<?php

declare(strict_types=1);

namespace App\Enums;

/** Catégorie d'un événement. */
enum EventCategory: string
{
    case Advocacy = 'advocacy';
    case Culture = 'culture';
    case Health = 'health';

    public function label(): string
    {
        return match ($this) {
            self::Advocacy => 'Plaidoyer et droits',
            self::Culture => 'Culture',
            self::Health => 'Santé et prévention',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
