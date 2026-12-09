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

    /**
     * Machine à états (MBR-AC-01) : transitions normales. Nouvelle -> en examen, acceptée, refusée ou archivée ; en examen -> acceptée,
     * refusée ou archivée ; acceptée et refusée -> archivée. Aucun retour en arrière sans la permission `applications.override`
     * (qui rouvre une décision : acceptée, refusée ou archivée -> en examen).
     *
     * @return list<self>
     */
    public function next(bool $override = false): array
    {
        $normal = match ($this) {
            self::New => [self::InReview, self::Accepted, self::Rejected, self::Archived],
            self::InReview => [self::Accepted, self::Rejected, self::Archived],
            self::Accepted, self::Rejected => [self::Archived],
            self::Archived => [],
        };

        return $override && $this !== self::New && $this !== self::InReview ? [...$normal, self::InReview] : $normal;
    }

    public function canMoveTo(self $to, bool $override = false): bool
    {
        return in_array($to, $this->next($override), true);
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
