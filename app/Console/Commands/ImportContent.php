<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Import\ContentImporter;
use Database\Seeders\ContentSeeder;
use Illuminate\Console\Command;

/** Importe le contenu extrait (JSON + articles Markdown) sans jamais écraser une fiche modifiée par un éditeur. */
final class ImportContent extends Command
{
    protected $signature = 'besyp:import-content
        {--force : écraser aussi les fiches éditées à la main (interdit en production sans --i-know-what-i-do)}
        {--i-know-what-i-do : confirme --force en production}';

    protected $description = 'Importe le contenu du site statique et les articles en base (idempotent, rapport final)';

    public function handle(ContentImporter $importer): int
    {
        if ($this->option('force')) {
            if (app()->isProduction() && ! $this->option('i-know-what-i-do')) {
                $this->error('--force est interdit en production sans --i-know-what-i-do.');

                return self::FAILURE;
            }
            $importer->force = true;
        }

        $this->callSilent('db:seed', ['--class' => ContentSeeder::class, '--force' => true]);
        $report = $importer->report;

        $this->table(['Table', 'Créés', 'Mis à jour', 'Inchangés', 'Ignorés (édités)'], array_map(
            fn ($label, $c) => [$label, $c['created'], $c['updated'], $c['unchanged'], $c['ignored']],
            array_keys($report->counts),
            $report->counts,
        ));
        foreach ($report->ignored as $line) {
            $this->warn("Ignoré (édité à la main) : {$line}");
        }
        foreach ($report->orphans as $line) {
            $this->warn("Orphelin (absent des données, conservé) : {$line}");
        }
        foreach ($report->warnings as $line) {
            $this->warn($line);
        }

        return self::SUCCESS;
    }
}
