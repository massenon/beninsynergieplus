<?php

declare(strict_types=1);

namespace App\Services\Import;

/** Rapport d'un import : créés, mis à jour, inchangés, ignorés (fiches éditées), orphelins, avertissements. */
final class ImportReport
{
    /** @var array<string, array{created: int, updated: int, unchanged: int, ignored: int}> */
    public array $counts = [];

    /** @var list<string> */
    public array $ignored = [];

    /** @var list<string> */
    public array $orphans = [];

    /** @var list<string> */
    public array $warnings = [];

    public function count(string $label, string $outcome): void
    {
        $this->counts[$label] ??= ['created' => 0, 'updated' => 0, 'unchanged' => 0, 'ignored' => 0];
        $this->counts[$label][$outcome]++;
    }

    public function total(string $outcome): int
    {
        return array_sum(array_column($this->counts, $outcome));
    }

    public function warn(string $message): void
    {
        if (! in_array($message, $this->warnings, true)) {
            $this->warnings[] = $message;
        }
    }
}
