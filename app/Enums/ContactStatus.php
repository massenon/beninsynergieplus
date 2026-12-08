<?php

declare(strict_types=1);

namespace App\Enums;

/** Statut d'un message de contact. */
enum ContactStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Replied = 'replied';
    case Spam = 'spam';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouveau',
            self::Read => 'Lu',
            self::Replied => 'Répondu',
            self::Spam => 'Indésirable',
            self::Archived => 'Archivé',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
