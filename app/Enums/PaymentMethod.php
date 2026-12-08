<?php

declare(strict_types=1);

namespace App\Enums;

/** Mode de paiement d'un don. */
enum PaymentMethod: string
{
    case MobileMoney = 'mobile_money';
    case BankTransfer = 'bank_transfer';
    case Paypal = 'paypal';
    case Cash = 'cash';
    case Card = 'card';

    public function label(): string
    {
        return match ($this) {
            self::MobileMoney => 'Mobile Money',
            self::BankTransfer => 'Virement bancaire',
            self::Paypal => 'PayPal',
            self::Cash => 'Espèces',
            self::Card => 'Carte bancaire',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
