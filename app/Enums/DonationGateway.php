<?php

declare(strict_types=1);

namespace App\Enums;

/** Passerelle de paiement. */
enum DonationGateway: string
{
    case RecordOnly = 'record_only';
    case Kkiapay = 'kkiapay';
    case Fedapay = 'fedapay';
    case Paypal = 'paypal';

    public function label(): string
    {
        return match ($this) {
            self::RecordOnly => 'Enregistrement seul',
            self::Kkiapay => 'KKiaPay',
            self::Fedapay => 'FedaPay',
            self::Paypal => 'PayPal',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
