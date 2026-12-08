<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Media;
use App\Services\Import\ContentImporter;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Base des seeders de contenu : lecture des JSON versionnés et import idempotent via ContentImporter. */
abstract class ContentDataSeeder extends Seeder
{
    /** @var array<string, int|null> cache des identifiants de média, propre à l'exécution du seeder */
    private array $mediaIds = [];

    protected function importer(): ContentImporter
    {
        return app(ContentImporter::class);
    }

    /** @return array<mixed> */
    protected function data(string $file): array
    {
        $path = rtrim((string) config('besyp.content_data_path'), '/').'/'.$file;
        if (! is_file($path)) {
            throw new RuntimeException("Données d'import introuvables : {$path} (lancer php artisan besyp:extract-static).");
        }

        return (array) json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
    }

    /** Identifiant du média pour une clé « img/adm-1 » ; avertit si le média est inconnu. */
    protected function mediaId(?string $key): ?int
    {
        if ($key === null) {
            return null;
        }
        $this->mediaIds[$key] ??= Media::query()->where('source_key', $key)->value('id');
        if ($this->mediaIds[$key] === null) {
            $this->importer()->report->warn("Média {$key} introuvable en base (lancer MediaSeeder).");
            unset($this->mediaIds[$key]);

            return null;
        }

        return (int) $this->mediaIds[$key];
    }

    /**
     * Copie les colonnes `<nom>_media` d'une ligne JSON vers `<nom>_media_id` (ou la colonne donnée).
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, string>  $map  clé JSON => colonne
     * @return array<string, int|null>
     */
    protected function mediaColumns(array $row, array $map): array
    {
        $out = [];
        foreach ($map as $jsonKey => $column) {
            $out[$column] = $this->mediaId($row[$jsonKey] ?? null);
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  list<string>  $keys
     * @return array<string, mixed>
     */
    protected function only(array $row, array $keys): array
    {
        $out = [];
        foreach ($keys as $key) {
            $out[$key] = $row[$key] ?? null;
        }

        return $out;
    }
}
