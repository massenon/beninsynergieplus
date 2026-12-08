<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Poster;

class PostersSeeder extends ContentDataSeeder
{
    public function run(): void
    {
        $rows = $this->data('posters.json');
        foreach ($rows as $row) {
            $mediaId = $this->mediaId($row['media']);
            if ($mediaId === null) {
                continue;
            }
            $this->importer()->upsert(Poster::class, $row, ['media_id' => $mediaId] + $this->only($row, ['title', 'label', 'year', 'position', 'is_visible']));
        }
        $this->importer()->orphans(Poster::class, array_column($rows, 'source_key'));
    }
}
