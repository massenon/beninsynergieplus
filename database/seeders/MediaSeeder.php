<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Media;
use Illuminate\Support\Facades\Storage;

/** Médias du site statique : lignes en base + copie des fichiers (sans transformation, sans écraser l'existant). */
class MediaSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('media.json');
        $source = rtrim((string) config('besyp.static_source'), '/');
        $disk = Storage::disk('public');
        $copied = 0;

        foreach ($rows as $row) {
            $attributes = $this->only($row, ['collection', 'disk', 'directory', 'base_name', 'extension', 'widths', 'width', 'height', 'mime', 'size', 'checksum', 'alt', 'title', 'license_status']);
            $this->importer()->upsert(Media::class, $row, $attributes);

            $dir = str_starts_with((string) $row['source_key'], 'site/') ? 'assets/site/img' : 'assets/img';
            $names = $row['widths'] === [] ? [$row['base_name'].'.'.$row['extension']] : array_map(fn ($w) => $row['base_name'].'-'.$w.'.'.$row['extension'], $row['widths']);
            foreach ($names as $name) {
                $from = "{$source}/{$dir}/{$name}";
                $to = $row['directory'].'/'.$name;
                if (is_file($from) && ! $disk->exists($to)) {
                    $disk->put($to, (string) file_get_contents($from));
                    $copied++;
                }
            }
        }

        $this->importer()->orphans(Media::class, array_column($rows, 'source_key'));
        if ($copied > 0) {
            $this->command?->info("{$copied} fichiers copiés dans le disque public.");
        }
    }
}
