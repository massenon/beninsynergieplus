<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Extraction\StaticSiteExtractor;
use Illuminate\Console\Command;
use Throwable;

/** Extrait le site statique besyp-refonte vers des JSON versionnés ; `--check` signale tout écart (CI). */
final class ExtractStatic extends Command
{
    protected $signature = 'besyp:extract-static
        {--source= : dossier du site statique (défaut : config besyp.static_source)}
        {--out= : dossier de sortie des JSON (défaut : config besyp.content_data_path)}
        {--check : ne rien écrire, comparer avec les JSON versionnés (code 1 en cas d\'écart)}';

    protected $description = 'Extrait le contenu du site statique (HTML) vers database/seeders/data/*.json';

    public function handle(): int
    {
        $source = (string) ($this->option('source') ?: config('besyp.static_source'));
        $out = rtrim((string) ($this->option('out') ?: config('besyp.content_data_path')), '/');

        try {
            $result = (new StaticSiteExtractor($source))->extract();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $encoded = [];
        foreach ($result['files'] as $name => $data) {
            $encoded[$name] = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
        }

        if ($this->option('check')) {
            return $this->check($out, $encoded);
        }

        if (! is_dir($out) && ! mkdir($out, 0775, true) && ! is_dir($out)) {
            $this->error("Impossible de créer {$out}");

            return self::FAILURE;
        }
        foreach ($encoded as $name => $json) {
            file_put_contents($out.'/'.$name, $json);
        }

        $this->info(count($encoded).' fichiers JSON écrits dans '.$out);
        foreach ($result['warnings'] as $warning) {
            $this->warn($warning);
        }

        return self::SUCCESS;
    }

    /** @param  array<string, string>  $encoded */
    private function check(string $out, array $encoded): int
    {
        $diff = [];
        foreach ($encoded as $name => $json) {
            $path = $out.'/'.$name;
            if (! is_file($path)) {
                $diff[] = "{$name} : absent du dépôt";
            } elseif (json_decode((string) file_get_contents($path), true) !== json_decode($json, true)) {
                $diff[] = "{$name} : différent de l'extraction courante";
            }
        }
        foreach (glob($out.'/*.json') ?: [] as $path) {
            // Fichiers rédigés à la main, hors extraction (propositions soumises à relecture humaine)
            if (! isset($encoded[basename($path)]) && ! in_array(basename($path), ['alt_proposals.json'], true)) {
                $diff[] = basename($path).' : fichier JSON inconnu de l\'extraction';
            }
        }

        if ($diff === []) {
            $this->info('Extraction identique aux JSON versionnés.');

            return self::SUCCESS;
        }
        foreach ($diff as $line) {
            $this->error($line);
        }

        return self::FAILURE;
    }
}
