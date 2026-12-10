<?php

declare(strict_types=1);

namespace Tests\Feature\Phase9;

use Tests\Feature\Phase5\Phase5TestCase;

/** Socle des tests de performance : base importée (ContentSeeder), mêmes pages publiques que les tests SEO. */
abstract class Phase9TestCase extends Phase5TestCase
{
    /** @return array<string, mixed>|null manifeste Vite (null si `npm run build` n'a pas été lancé) */
    protected function manifest(): ?array
    {
        $path = public_path('build/manifest.json');

        return is_file($path) ? json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR) : null;
    }

    protected function gz(string $file): int
    {
        return strlen((string) gzencode((string) file_get_contents($file), 9));
    }
}
