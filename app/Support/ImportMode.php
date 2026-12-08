<?php

declare(strict_types=1);

namespace App\Support;

/** Drapeau partagé par tous les modèles : vrai pendant un import (les écritures ne comptent pas comme des éditions manuelles). */
final class ImportMode
{
    private static bool $active = false;

    public static function active(): bool
    {
        return self::$active;
    }

    public static function run(callable $callback): mixed
    {
        $previous = self::$active;
        self::$active = true;

        try {
            return $callback();
        } finally {
            self::$active = $previous;
        }
    }
}
