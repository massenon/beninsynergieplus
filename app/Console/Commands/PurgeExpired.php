<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Privacy\PurgeExpired as Purger;
use Illuminate\Console\Command;

/** Purge des données personnelles arrivées à échéance (plan 8.6). `--dry-run` : compte sans rien modifier. */
class PurgeExpired extends Command
{
    protected $signature = 'besyp:purge-expired {--dry-run : Compter les fiches à purger sans rien modifier}';

    protected $description = 'Anonymise les données personnelles arrivées à échéance de conservation (rapport journalisé, sans donnée personnelle)';

    public function handle(Purger $purger): int
    {
        $report = $purger->run((bool) $this->option('dry-run'));
        foreach ($report['tables'] as $table => $n) {
            $this->line(sprintf('%-28s %d', $table, $n));
        }
        $this->info(($report['dry_run'] ? 'Purge à blanc' : 'Purge').' : '.$report['total'].' fiche(s) concernée(s).');

        return self::SUCCESS;
    }
}
