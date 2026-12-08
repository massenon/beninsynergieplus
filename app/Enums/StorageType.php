<?php

declare(strict_types=1);

namespace App\Enums;

/** Type de stockage. */
enum StorageType: string
{
    case Cookie = 'cookie';
    case LocalStorage = 'local_storage';

    public function label(): string
    {
        return match ($this) {
            self::Cookie => 'Cookie',
            self::LocalStorage => 'Stockage local',
        };
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_map(fn (self $c): string => $c->value, self::cases());
    }
}
