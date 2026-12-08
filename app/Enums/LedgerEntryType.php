<?php

declare(strict_types=1);

namespace App\Enums;

/** Type de mouvement du journal des dons. */
enum LedgerEntryType: string
{
    case Received = 'received';
    case Confirmed = 'confirmed';
    case Refund = 'refund';
    case Reversal = 'reversal';
    case Adjustment = 'adjustment';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Reçu',
            self::Confirmed => 'Confirmé',
            self::Refund => 'Remboursement',
            self::Reversal => 'Contre-passation',
            self::Adjustment => 'Ajustement',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
