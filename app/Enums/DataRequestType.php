<?php

declare(strict_types=1);

namespace App\Enums;

/** Type de demande d'exercice de droits. */
enum DataRequestType: string
{
    case Access = 'access';
    case Rectification = 'rectification';
    case Erasure = 'erasure';
    case Objection = 'objection';

    public function label(): string
    {
        return match ($this) {
            self::Access => 'Accès',
            self::Rectification => 'Rectification',
            self::Erasure => 'Effacement',
            self::Objection => 'Opposition',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
