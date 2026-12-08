<?php

declare(strict_types=1);

namespace App\Enums;

/** Catégorie de partenaire. */
enum PartnerCategory: string
{
    case Technical = 'technical';
    case Financial = 'financial';
    case Institutional = 'institutional';

    public function label(): string
    {
        return match ($this) {
            self::Technical => 'Technique',
            self::Financial => 'Financier',
            self::Institutional => 'Institutionnel',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
