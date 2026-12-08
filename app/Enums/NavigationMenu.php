<?php

declare(strict_types=1);

namespace App\Enums;

/** Menus de navigation. */
enum NavigationMenu: string
{
    case Header = 'header';
    case HeaderActions = 'header_actions';
    case FooterActions = 'footer_actions';
    case FooterLegal = 'footer_legal';

    public function label(): string
    {
        return match ($this) {
            self::Header => 'En-tête',
            self::HeaderActions => "Actions de l'en-tête",
            self::FooterActions => 'Pied de page (actions)',
            self::FooterLegal => 'Pied de page (légal)',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
