<?php

declare(strict_types=1);

namespace App\Enums;

/** Statut d'une proposition de texte alternatif (revue par BESYP avant toute publication). */
enum AltReviewStatus: string
{
    case Proposed = 'proposed';
    case Validated = 'validated';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Proposed => 'À valider',
            self::Validated => 'Validé et publié',
            self::Rejected => 'Rejeté',
        };
    }
}
