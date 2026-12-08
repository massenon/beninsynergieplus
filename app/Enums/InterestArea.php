<?php

declare(strict_types=1);

namespace App\Enums;

/** Centres d'intérêt d'un membre (4 valeurs). */
enum InterestArea: string
{
    case Health = 'health';
    case Advocacy = 'advocacy';
    case Protection = 'protection';
    case Leadership = 'leadership';

    public function label(): string
    {
        return match ($this) {
            self::Health => 'Santé, bien-être et prévention VIH',
            self::Advocacy => 'Plaidoyer et droits humains',
            self::Protection => 'Protection et lutte contre les VBG',
            self::Leadership => 'Leadership, formation et autonomisation',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
