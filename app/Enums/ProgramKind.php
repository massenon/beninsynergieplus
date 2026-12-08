<?php

declare(strict_types=1);

namespace App\Enums;

/** Type de programme ou d'action. */
enum ProgramKind: string
{
    case Axis = 'axis';
    case Flagship = 'flagship';
    case Tool = 'tool';
    case Domain = 'domain';
    case Mission = 'mission';

    public function label(): string
    {
        return match ($this) {
            self::Axis => 'Axe',
            self::Flagship => 'Programme phare',
            self::Tool => 'Outil',
            self::Domain => 'Domaine',
            self::Mission => 'Mission',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
