<?php

declare(strict_types=1);

namespace App\Enums;

/** Statut d'une demande de droits. */
enum DataRequestStatus: string
{
    case Received = 'received';
    case InProgress = 'in_progress';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Reçue',
            self::InProgress => 'En cours',
            self::Closed => 'Clôturée',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
