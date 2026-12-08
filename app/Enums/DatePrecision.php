<?php

declare(strict_types=1);

namespace App\Enums;

/** Précision de la date d'un événement. */
enum DatePrecision: string
{
    case None = 'none';
    case Year = 'year';
    case Day = 'day';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Sans date',
            self::Year => 'Année',
            self::Day => 'Jour',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
