<?php

declare(strict_types=1);

namespace App\Enums;

/** Statut d'une demande d'adhésion. */
enum ApplicationStatus: string
{
    case New = 'new';
    case InReview = 'in_review';
    case Accepted = 'accepted';
    case Rejected = 'rejected';
    case Archived = 'archived';

    public function label(): string
    {
        return match ($this) {
            self::New => 'Nouvelle',
            self::InReview => 'En examen',
            self::Accepted => 'Acceptée',
            self::Rejected => 'Refusée',
            self::Archived => 'Archivée',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
