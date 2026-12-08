<?php

declare(strict_types=1);

namespace App\Enums;

/** Catégorie de cookie. */
enum CookieCategory: string
{
    case Necessary = 'necessary';
    case Optional = 'optional';

    public function label(): string
    {
        return match ($this) {
            self::Necessary => 'Nécessaire',
            self::Optional => 'Optionnel',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
